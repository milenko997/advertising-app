<?php

namespace App\Policies;

use App\Models\Advertisement;
use App\Models\User;

class AdvertisementPolicy
{
    public function update(User $user, Advertisement $advertisement): bool
    {
        return $user->isAdmin() || $user->id === $advertisement->user_id;
    }

    public function delete(User $user, Advertisement $advertisement): bool
    {
        return $user->isAdmin() || $user->id === $advertisement->user_id;
    }

    public function restore(User $user, Advertisement $advertisement): bool
    {
        // An ad removed by moderation must not be brought back by its owner.
        if ($advertisement->deleted_by_admin) {
            return $user->isAdmin();
        }

        return $user->isAdmin() || $user->id === $advertisement->user_id;
    }

    public function forceDelete(User $user, Advertisement $advertisement): bool
    {
        if ($advertisement->deleted_by_admin) {
            return $user->isAdmin();
        }

        return $user->isAdmin() || $user->id === $advertisement->user_id;
    }
}
