<?php

namespace App\Rules;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use Illuminate\Support\Facades\Auth;

abstract class BaseRule
{
    /**
     * Deteksi apakah current user adalah admin
     */
    protected static function isCurrentUserAdmin(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return in_array($user->idroles ?? '', array_keys(KoperasiConstants::ADMIN_ROLES));
    }

    /**
     * Get current user role
     */
    protected static function getCurrentUserRole(): ?string
    {
        $user = Auth::user();

        return $user->idroles ?? null;
    }

    /**
     * Get current username
     */
    protected static function getCurrentUsername(): ?string
    {
        $user = Auth::user();

        return $user->username ?? null;
    }
}
