<?php

namespace App\Services\Crm;

use App\Jobs\SendLoggedMail;
use App\Mail\EnquiryReceived;
use App\Mail\NewLeadAlert;
use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\Project;
use App\Models\User;
use App\Notifications\AdminAlert;
use App\Support\Phone;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class LeadService
{
    public function createFromWebsite(array $data, array $attribution, ?string $ip): Lead
    {
        $last = $attribution['last'] ?? [];
        $lead = $this->create($data + [
            'lead_source_id' => $this->sourceFor($last)->id,
            'landing_url' => $last['landing_url'] ?? null,
            'referrer_url' => $last['referrer_url'] ?? null,
            'first_touch' => $attribution['first'] ?? null,
            'last_touch' => $last ?: null,
            'ip_address' => $ip,
        ] + Arr::only($last, ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term']), 'Enquiry sent from the website');

        if ($to = setting('notify_email', setting('email'))) {
            SendLoggedMail::queueFor($to, new NewLeadAlert($lead), 'new_lead', $lead);
        }
        if ($lead->email && setting('send_acknowledgement') === '1') {
            SendLoggedMail::queueFor($lead->email, new EnquiryReceived(), 'enquiry_acknowledgement', $lead);
        }

        return $lead;
    }

    public function create(array $data, string $note = 'Lead added'): Lead
    {
        $lead = DB::transaction(function () use ($data, $note) {
            $data['duplicate_of_id'] = optional($this->findDuplicate($data['email'] ?? null, $data['phone'] ?? null))->id;
            $lead = Lead::create($data + ['status' => 'new']);
            $lead->statusHistory()->create(['to_status' => $lead->status, 'user_id' => auth()->id()]);
            $this->log($lead, 'system', $note . '.');

            return $lead;
        });

        $users = User::permission('leads.view_all')->where('is_active', true)->get()
            ->reject(function (User $user) {
                return $user->id === auth()->id();
            });
        Notification::send($users, new AdminAlert('New lead: ' . $lead->name, route('admin.leads.show', $lead), 'lead'));
        if ($lead->assigned_to) {
            $this->notifyAssignee($lead);
        }

        return $lead;
    }

    public function findDuplicate(?string $email, ?string $phone, ?int $exceptId = null): ?Lead
    {
        $key = Phone::key($phone);
        if (!$email && !$key) {
            return null;
        }

        return Lead::where(function ($q) use ($email, $key) {
            if ($email) {
                $q->orWhere('email', $email);
            }
            if ($key) {
                $q->orWhere('phone_key', $key);
            }
        })->when($exceptId, function ($q) use ($exceptId) {
            $q->where('id', '!=', $exceptId);
        })->oldest('id')->first();
    }

    public function changeStatus(Lead $lead, string $status, ?string $reason = null): void
    {
        if ($lead->status === $status) {
            return;
        }
        if ($status === 'lost' && !trim((string) $reason)) {
            throw ValidationException::withMessages(['reason' => 'Say why the lead was lost.']);
        }
        if ($lead->project()->withTrashed()->exists() && $status !== 'won') {
            throw ValidationException::withMessages(['status' => 'This lead already has a project, so it stays Won.']);
        }

        DB::transaction(function () use ($lead, $status, $reason) {
            $from = $lead->status;
            $closed = in_array($status, ['won', 'lost'], true);
            $lead->update([
                'status' => $status,
                'lost_reason' => $status === 'lost' ? $reason : null,
                'closed_at' => $closed ? now() : null,
                'first_contacted_at' => $lead->first_contacted_at ?: ($status === 'lost' ? null : now()),
            ]);
            $lead->statusHistory()->create(['from_status' => $from, 'to_status' => $status, 'reason' => $reason, 'user_id' => auth()->id()]);
            $this->log($lead, 'system', 'Status: ' . Lead::STATUSES[$from] . ' to ' . Lead::STATUSES[$status] . '.' . ($reason ? ' ' . $reason : ''));
            ActivityLog::record('status', $lead, $lead->activityLabel() . ': ' . $from . ' to ' . $status);
        });
    }

    public function assign(Lead $lead, ?int $userId): void
    {
        if ($lead->assigned_to === $userId) {
            return;
        }
        $lead->update(['assigned_to' => $userId]);
        $lead->load('assignee');
        $this->log($lead, 'system', $lead->assignee ? 'Assigned to ' . $lead->assignee->name . '.' : 'Assignment removed.');
        $this->notifyAssignee($lead);
    }

    /** Turn a won lead into a client and project. Calling it twice returns the same project. */
    public function convert(Lead $lead): Project
    {
        return DB::transaction(function () use ($lead) {
            $lead = Lead::whereKey($lead->id)->lockForUpdate()->firstOrFail();
            if ($project = $lead->project()->withTrashed()->first()) {
                return $project;
            }
            if ($lead->status !== 'won') {
                throw ValidationException::withMessages(['status' => 'Only a won lead can become a project.']);
            }

            $client = $lead->client ?: $this->matchClient($lead) ?: Client::create([
                'name' => $lead->name, 'email' => $lead->email, 'phone' => $lead->phone,
            ]);
            $service = optional($lead->service)->name;
            $project = Project::create([
                'title' => trim($lead->name . ($service ? ' - ' . $service : '')),
                'client_id' => $client->id,
                'lead_id' => $lead->id,
                'category' => $lead->project_category,
                'type' => $service,
                'location' => $lead->project_location,
                'area_sqft' => $lead->project_area,
                'description' => $lead->message,
                'manager_id' => $lead->assigned_to,
            ]);
            $project->update(['reference' => 'P-' . str_pad($project->id, 5, '0', STR_PAD_LEFT)]);
            $lead->update(['client_id' => $client->id]);
            $this->log($lead, 'system', 'Converted to project ' . $project->reference . '.');

            return $project;
        });
    }

    public function log(Lead $lead, string $type, string $body, $happenedAt = null): void
    {
        $lead->activities()->create(['type' => $type, 'body' => $body, 'user_id' => auth()->id(), 'happened_at' => $happenedAt ?: now()]);
    }

    private function matchClient(Lead $lead): ?Client
    {
        if (!$lead->email && !$lead->phone_key) {
            return null;
        }

        return Client::where(function ($q) use ($lead) {
            if ($lead->email) {
                $q->orWhere('email', $lead->email);
            }
            if ($lead->phone_key) {
                $q->orWhere('phone_key', $lead->phone_key);
            }
        })->first();
    }

    private function notifyAssignee(Lead $lead): void
    {
        if ($lead->assigned_to && $lead->assigned_to !== auth()->id()) {
            $lead->assignee->notify(new AdminAlert('Lead assigned to you: ' . $lead->name, route('admin.leads.show', $lead), 'assignment'));
        }
    }

    private function sourceFor(array $touch): LeadSource
    {
        $medium = strtolower($touch['utm_medium'] ?? '');
        $host = parse_url($touch['referrer_url'] ?? '', PHP_URL_HOST) ?: '';
        if (in_array($medium, ['cpc', 'ppc', 'paid', 'paid_social', 'display'], true)) {
            $slug = 'paid-ads';
        } elseif (preg_match('/(^|\.)(google|bing|duckduckgo|yahoo|ecosia)\./', $host)) {
            $slug = 'organic-search';
        } elseif (preg_match('/(^|\.)(facebook|instagram|linkedin|youtube|pinterest|x|twitter|t)\.(com|co)$/', $host) || $medium === 'social') {
            $slug = 'social-media';
        } elseif ($host || !empty($touch['utm_source'])) {
            $slug = 'referral';
        } else {
            $slug = 'website-direct';
        }

        return LeadSource::firstOrCreate(['slug' => $slug], ['name' => ucfirst(str_replace('-', ' ', $slug))]);
    }
}
