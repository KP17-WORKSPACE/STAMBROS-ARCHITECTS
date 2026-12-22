<?php

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;

class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('leads.view');
    }

    public function view(User $user, Lead $lead): bool
    {
        return $user->can('leads.view') && $this->owns($user, $lead);
    }

    public function create(User $user): bool
    {
        return $user->can('leads.manage');
    }

    public function update(User $user, Lead $lead): bool
    {
        return $user->can('leads.manage') && $this->owns($user, $lead);
    }

    public function delete(User $user, Lead $lead): bool
    {
        return $user->can('leads.delete') && $this->owns($user, $lead);
    }

    private function owns(User $user, Lead $lead): bool
    {
        return $user->can('leads.view_all') || $lead->assigned_to === null || (int) $lead->assigned_to === $user->id;
    }
}
