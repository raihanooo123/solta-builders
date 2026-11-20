<?php

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Leads: owners only. Leads come from the quote form, so they are never
 * created in the admin; anonymised leads can no longer be edited.
 */
class LeadPolicy extends OwnerPolicy
{
    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $record): bool
    {
        return parent::update($user, $record) && $record instanceof Lead && $record->anonymised_at === null;
    }

    /** CSV export of personal data. */
    public function export(User $user): bool
    {
        return $this->allowed($user);
    }
}
