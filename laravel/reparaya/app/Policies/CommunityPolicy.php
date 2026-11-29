<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Community;
use App\Models\User;

final class CommunityPolicy
{
    /**
     * Solo una gestora con empresa vinculada puede crear comunidades.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::PropertyManager)
            && $user->managementCompany !== null;
    }

    /**
     * Solo la gestora propietaria de la comunidad puede editarla.
     */
    public function update(User $user, Community $community): bool
    {
        return $this->belongsToUserCompany($user, $community);
    }

    /**
     * Solo la gestora propietaria de la comunidad puede eliminarla.
     */
    public function delete(User $user, Community $community): bool
    {
        return $this->belongsToUserCompany($user, $community);
    }

    private function belongsToUserCompany(User $user, Community $community): bool
    {
        $company = $user->managementCompany;

        return $user->hasRole(UserRole::PropertyManager)
            && $company !== null
            && $community->management_company_id === $company->id;
    }
}