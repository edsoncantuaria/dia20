<?php

namespace App\Policies;

use App\Models\Revenue;
use App\Models\User;

class RevenuePolicy
{
    public function view(User $user, Revenue $revenue): bool
    {
        return $revenue->business->user_id === $user->id;
    }

    public function delete(User $user, Revenue $revenue): bool
    {
        return $revenue->business->user_id === $user->id;
    }
}
