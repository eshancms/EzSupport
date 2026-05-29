<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Registered;

class AssignCustomerRole
{
    public function handle(Registered $event): void
    {
        $user = $event->user;
        if ($user->roles->isEmpty()) {
            $user->assignRole('customer');
        }
    }
}
