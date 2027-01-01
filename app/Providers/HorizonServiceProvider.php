<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\HorizonApplicationServiceProvider;

class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    /**
     * Decide who can open the Horizon dashboard outside the local environment.
     *
     * Emails are not verified and PostgreSQL treats a different letter case as a different email, so only an exact match
     * is accepted. Register an account before adding its email to the list.
     */
    protected function gate(): void
    {
        Gate::define('viewHorizon', fn (User $user): bool => in_array($user->email, config('resolvedesk.horizon_emails'), true));
    }
}
