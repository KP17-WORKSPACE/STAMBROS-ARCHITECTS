<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\LeadController;
use App\Mail\EnquiryReceived;
use App\Mail\NewLeadAlert;
use App\Models\Client;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\MessageLog;
use App\Models\Project;
use App\Services\Crm\EnquiryGuard;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Tests\SeededTestCase;

class LeadTest extends SeededTestCase
{
    private function enquiry(array $extra = []): array
    {
        return $extra + ['name' => 'Asha Rao', 'email' => 'asha@example.com', 'phone' => '+91 98765 43210', 'message' => 'New house', 'service' => 'Interior Design',
            'project_category' => 'Residential', 'project_area' => '1200', 'project_location' => 'Pune', 'form_token' => Crypt::encryptString((string) (time() - 30))];
    }

    private function lead(array $extra = []): Lead
    {
        return Lead::create($extra + ['name' => 'Lead', 'email' => 'lead@example.com', 'status' => 'new']);
    }

    public function test_enquiry_becomes_a_lead_with_source_and_messages()
    {
        Mail::fake();
        $admin = $this->user('Admin');
        $this->get('/?utm_source=google&utm_medium=cpc&utm_campaign=homes');
        $cookie = json_encode(['first' => ['landing_url' => 'http://x/a', 'at' => '2026-01-01'], 'last' => ['landing_url' => 'http://x/b', 'utm_medium' => 'cpc', 'utm_campaign' => 'homes']]);
        $this->withCookie('visit_source', $cookie)->from('/')->post('/enquiry', $this->enquiry())->assertSessionHas('enquiry_sent')->assertRedirect(url('/') . '#contact-form');

        $lead = Lead::first();
        $this->assertSame('L-00001', $lead->reference);
        $this->assertSame('Interior Design', $lead->service->name);
        $this->assertSame('homes', $lead->utm_campaign);
        $this->assertSame('Paid ads', $lead->source->name);
        $this->assertSame('http://x/a', $lead->first_touch['landing_url']);
        $this->assertCount(1, $admin->notifications);
        Mail::assertSent(NewLeadAlert::class);
        Mail::assertSent(EnquiryReceived::class);
        $this->assertSame(2, MessageLog::where('status', 'sent')->count());

        $this->from('/')->post('/enquiry', $this->enquiry(['email' => 'other@example.com', 'phone' => '098765-43210']));
        $this->assertSame($lead->id, Lead::latest('id')->first()->duplicate_of_id);
    }

    public function test_project_form_sends_by_itself_and_shows_its_own_messages()
    {
        $inForm = function (string $id, string $html): string {
            preg_match('#<form[^>]*id="' . $id . '".*?</form>#s', $html, $m);

            return $m[0];
        };
        // An error stays in the project form, with the typed text.
        $this->from('/')->post('/enquiry', $this->enquiry(['form' => 'project', 'email' => 'bad']))->assertRedirect(url('/') . '#project-form')->assertSessionHasErrors('email', null, 'project');
        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('form-msg bad', $inForm('project-form', $html));
        $this->assertStringContainsString('Asha Rao', $inForm('project-form', $html));
        $this->assertStringNotContainsString('form-msg', $inForm('contact-form', $html));
        $this->assertStringNotContainsString('Asha Rao', $inForm('contact-form', $html));
        $this->from('/')->post('/enquiry', $this->enquiry(['form' => 'project', 'service' => '']))->assertSessionHasErrors('service', null, 'project');
        $this->assertSame(0, Lead::count());

        $this->from('/')->post('/enquiry', $this->enquiry(['form' => 'project', 'message' => '']))->assertRedirect(url('/') . '#project-form');
        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('form-msg ok', $inForm('project-form', $html));
        $this->assertStringNotContainsString('form-msg', $inForm('contact-form', $html));
        $lead = Lead::first();
        $this->assertSame(['Residential', 'Pune', 1200.0], [$lead->project_category, $lead->project_location, $lead->project_area]);
    }

    public function test_forms_can_be_sent_without_reloading_the_page()
    {
        $this->postJson('/enquiry', $this->enquiry(['form' => 'project', 'email' => 'bad']))->assertStatus(422)->assertJsonValidationErrors('email');
        foreach (['project', 'contact'] as $form) {
            $this->postJson('/enquiry', $this->enquiry(['form' => $form]))->assertOk()->assertJsonStructure(['message']);
        }
        $this->assertSame(2, Lead::count());
    }

    public function test_visit_source_is_recorded()
    {
        $this->get('/?utm_source=google&utm_campaign=homes')->assertCookie('visit_source');
    }

    public function test_mail_failure_does_not_lose_the_enquiry()
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
        $this->from('/')->post('/enquiry', $this->enquiry())->assertSessionHas('enquiry_sent');
        $this->assertSame(1, Lead::count());
        $this->assertSame(2, MessageLog::where('status', 'failed')->count());
    }

    public function test_spam_and_invalid_enquiries()
    {
        $this->from('/')->post('/enquiry', $this->enquiry(['company_website' => 'http://spam']))->assertSessionHas('enquiry_sent');
        $this->from('/')->post('/enquiry', $this->enquiry(['form_token' => EnquiryGuard::token()]))->assertSessionHasErrors('form_token', null, 'contact');
        $this->from('/')->post('/enquiry', $this->enquiry(['email' => 'nope', 'message' => '']))->assertSessionHasErrors(['email', 'message'], null, 'contact');
        $this->assertSame(0, Lead::count());
        $this->from('/')->post('/enquiry', []);
        $this->from('/')->post('/enquiry', []);
        $this->from('/')->post('/enquiry', [])->assertStatus(429);
    }

    public function test_stage_changes_are_recorded_and_lost_needs_a_reason()
    {
        $user = $this->user('Admin');
        $lead = $this->lead();
        $this->actingAs($user)->postJson(route('admin.leads.status', $lead), ['status' => 'lost'])->assertStatus(422);
        $this->postJson(route('admin.leads.status', $lead), ['status' => 'lost', 'reason' => 'Budget'])->assertOk();
        $lead->refresh();
        $this->assertSame('Budget', $lead->lost_reason);
        $history = $lead->statusHistory()->first();
        $this->assertSame(['new', 'lost', $user->id], [$history->from_status, $history->to_status, (int) $history->user_id]);
    }

    public function test_conversion_happens_once_and_reuses_the_client()
    {
        $client = Client::create(['name' => 'Known', 'email' => 'lead@example.com']);
        $lead = $this->lead(['project_location' => 'Pune', 'project_area' => 900]);
        $this->actingAs($this->user('Admin'));
        $this->post(route('admin.leads.convert', $lead))->assertSessionHasErrors('status');
        $this->post(route('admin.leads.status', $lead), ['status' => 'won']);
        $this->post(route('admin.leads.convert', $lead))->assertRedirect();
        $this->post(route('admin.leads.convert', $lead));
        $this->assertSame(1, Project::count());
        $project = Project::first();
        $this->assertSame([$client->id, 'Pune', 'P-00001'], [$project->client_id, $project->location, $project->reference]);
        $this->post(route('admin.leads.status', $lead), ['status' => 'new'])->assertSessionHasErrors('status');
    }

    public function test_sales_people_see_only_their_own_and_unassigned_leads()
    {
        $sales = $this->user('Sales Executive');
        $other = $this->user('Sales Executive');
        $mine = $this->lead(['name' => 'Mine lead', 'assigned_to' => $sales->id]);
        $theirs = $this->lead(['name' => 'Theirs lead', 'assigned_to' => $other->id]);
        $this->actingAs($sales);
        $this->get(route('admin.leads.index'))->assertOk()->assertSee('Mine lead')->assertDontSee('Theirs lead');
        $this->get(route('admin.leads.board'))->assertOk()->assertDontSee('Theirs lead');
        $this->get(route('admin.leads.show', $mine))->assertOk();
        $this->get(route('admin.leads.show', $theirs))->assertForbidden();
        $this->post(route('admin.leads.assign', $mine), ['assigned_to' => $other->id])->assertForbidden();
        $this->post(route('admin.leads.bulk'), ['ids' => [$theirs->id], 'action' => 'priority', 'priority' => 'high']);
        $this->assertSame('normal', $theirs->fresh()->priority);
        $this->post(route('admin.leads.bulk'), ['ids' => [$mine->id], 'action' => 'delete'])->assertForbidden();
        $this->get(route('admin.leads.export'))->assertForbidden();
        $this->delete(route('admin.leads.destroy', $mine))->assertForbidden();
    }

    public function test_follow_ups_and_reminders()
    {
        $user = $this->user('Admin');
        $lead = $this->lead();
        $this->actingAs($user)->post(route('admin.followups.store', $lead), ['type' => 'call', 'due_at' => now()->addHour()->format('Y-m-d\TH:i'), 'assigned_to' => $user->id])->assertSessionHas('success');
        $this->artisan('followups:remind');
        $this->assertCount(0, $user->notifications()->get());
        $this->travel(2)->hours();
        $this->get(route('admin.followups.index'))->assertOk()->assertSee('Overdue (1)');
        $this->artisan('followups:remind');
        $this->artisan('followups:remind');
        $this->assertCount(1, $user->notifications()->get());
        $this->get(route('admin.notifications'))->assertOk()->assertSee('Call with Lead');
        $this->post(route('admin.followups.complete', FollowUp::first()), ['outcome' => 'Agreed']);
        $this->assertNotNull(FollowUp::first()->completed_at);
        $this->get(route('admin.leads.show', $lead))->assertOk()->assertSee('Agreed');
    }

    public function test_export_is_safe_for_excel()
    {
        $this->assertSame("'=HYPERLINK(1)", LeadController::csvSafe('=HYPERLINK(1)'));
        $this->lead(['name' => 'Exported']);
        $this->assertStringContainsString('Exported', $this->actingAs($this->user('Admin'))->get(route('admin.leads.export'))->streamedContent());
    }

    public function test_lead_can_be_added_and_edited_by_hand()
    {
        $this->actingAs($this->user('Admin'));
        $this->get(route('admin.leads.create'))->assertOk();
        $this->post(route('admin.leads.store'), ['name' => 'Walk in', 'phone' => '9876543210', 'priority' => 'high'])->assertRedirect();
        $lead = Lead::first();
        $this->get(route('admin.leads.edit', $lead))->assertOk();
        $this->put(route('admin.leads.update', $lead), ['name' => 'Walk in 2', 'phone' => '9876543210', 'priority' => 'low'])->assertRedirect();
        $this->assertSame('Walk in 2', $lead->fresh()->name);
    }
}
