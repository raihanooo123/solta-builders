<?php

namespace App\Policies;

use App\Models\User;

/**
 * Owners only: leads (personal data), users, estimator rates, insurance,
 * accreditations and coverage rules. Settings pages and exports check
 * User::isOwner() directly.
 */
class OwnerPolicy extends ContentPolicy
{
    protected function allowed(User $user): bool
    {
        return parent::allowed($user) && $user->isOwner();
    }
}
