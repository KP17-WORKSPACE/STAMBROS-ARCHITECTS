<?php

namespace App\Console\Commands;

use App\Models\FollowUp;
use App\Notifications\AdminAlert;
use Illuminate\Console\Command;

class RemindFollowUps extends Command
{
    protected $signature = 'followups:remind';

    protected $description = 'Notify people about follow-ups due in the next 30 minutes or overdue';

    public function handle()
    {
        $due = FollowUp::pending()->whereNull('reminded_at')->where('due_at', '<=', now()->addMinutes(30))
            ->whereNotNull('assigned_to')->whereHas('lead')->with(['lead', 'assignee'])->get();
        foreach ($due as $followUp) {
            $followUp->assignee->notify(new AdminAlert(
                FollowUp::TYPES[$followUp->type] . ' with ' . $followUp->lead->name . ' at ' . $followUp->due_at->format('j M, g:i a'),
                route('admin.leads.show', $followUp->lead_id),
                'follow-up'
            ));
            $followUp->update(['reminded_at' => now()]);
        }
        $this->info($due->count() . ' reminders sent.');

        return 0;
    }
}
