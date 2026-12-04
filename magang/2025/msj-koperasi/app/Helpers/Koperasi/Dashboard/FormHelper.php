<?php

namespace App\Helpers\Koperasi\Dashboard;

use App\Helpers\Format_Helper;
use App\Helpers\Function_Helper;

class FormHelper
{
    public static function prepareBaseData($data): array
    {
        $data['format'] = new Format_Helper();
        $syslog = new Function_Helper();
        
        $userResult = self::validateUserSession();
        
        if ($userResult['error']) {
            return $userResult;
        }

        $data['user_login'] = $userResult['user'];
        $data['role'] = $userResult['user']->idroles;

        return $data;
    }

    public static function validateUserSession(): array
    {
        $user = DashboardRepositories::getUserLogin();
        
        if (!$user) {
            auth()->logout();
            session()->invalidate();
            session()->regenerateToken();
            
            return [
                'error' => true,
                'redirect' => '/login',
                'message' => 'Session expired. Please login again.'
            ];
        }

        return ['user' => $user, 'error' => false];
    }

    public static function getMemberByUser($user)
    {
        return $user->mst_anggota;
    }

    public static function prepareDateInfo(): array
    {
        return [
            'current_month' => date('m'),
            'current_year' => date('Y'),
        ];
    }

    public static function ensureHistoriPinjaman($data): array
    {
        if (!isset($data['historiPinjaman'])) {
            $data['historiPinjaman'] = collect();
        }

        return $data;
    }
}