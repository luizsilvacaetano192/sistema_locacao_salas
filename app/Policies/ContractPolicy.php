<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Contract;
use App\Models\User;

final class ContractPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function view(User $user, Contract $contract): bool
    {
        return $contract->booking()->where('user_id', $user->id)->exists();
    }

    public function uploadSigned(User $user, Contract $contract): bool
    {
        return $this->view($user, $contract);
    }
}
