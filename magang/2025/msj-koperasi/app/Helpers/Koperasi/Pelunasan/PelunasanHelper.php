<?php

namespace App\Helpers\Koperasi\Pelunasan;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Models\TrsPelunasan;
use Illuminate\Support\Facades\DB;

class PelunasanHelper
{

    /**
     * Pemetaan status dengan teks Bahasa Indonesia dan properti tampilan
     */
    private const STATUS_MAP = [
        'pending' => [
            'text' => 'Menunggu Persetujuan',
            'badge' => 'warning',
            'color' => 'warning',
            'icon' => 'bi-clock-history',
        ],
        'approve' => [
            'text' => 'Disetujui',
            'badge' => 'success',
            'color' => 'success',
            'icon' => 'bi-check-circle-fill',
        ],
        'rejected' => [
            'text' => 'Ditolak',
            'badge' => 'danger',
            'color' => 'danger',
            'icon' => 'bi-x-circle-fill',
        ],
    ];

    /**
     * Format status ke teks lokal Bahasa Indonesia
     *
     */
    public static function formatStatus(string $status): string
    {
        return self::STATUS_MAP[$status]['text'] ?? ucfirst($status);
    }

    /**
     * Dapatkan HTML badge Bootstrap untuk status
     *
     */
    public static function getStatusBadge(string $status): string
    {
        $config = self::STATUS_MAP[$status] ?? ['text' => ucfirst($status), 'badge' => 'secondary'];
        $badgeClass = 'badge bg-'.$config['badge'];
        $text = htmlspecialchars($config['text']);

        return "<span class=\"{$badgeClass}\">{$text}</span>";
    }

    /**
     * Dapatkan nama kelas warna status
     *
     */
    public static function getStatusColor(string $status): string
    {
        return self::STATUS_MAP[$status]['color'] ?? 'secondary';
    }

    /**
     * GDapatkan nama kelas ikon status
     *
     */
    public static function getStatusIcon(string $status): string
    {
        return self::STATUS_MAP[$status]['icon'] ?? 'bi-question-circle';
    }

    /**
     * Format nominal dengan pemisah ribuan
     *
     */
    public static function formatNominal(float $nominal, int $decimals = 0): string
    {
        return number_format($nominal, $decimals, ',', '.');
    }

    /**
     * Format nominal dengan awalan mata uang
     *
     */
    public static function formatNominalWithCurrency(float $nominal, int $decimals = 0): string
    {
        return 'Rp '.self::formatNominal($nominal, $decimals);
    }

    /**
     * Format tanggal ke format tanggal Indonesia
     *
     */
    public static function formatDate($date, string $format = 'd/m/Y'): string
    {
        if (! $date) {
            return '-';
        }

        try {
            if (is_string($date)) {
                $date = \Carbon\Carbon::parse($date);
            }

            return $date->format($format);
        } catch (\Exception $e) {
            return '-';
        }
    }

    /**
     * Format tanggal dan waktu ke format tanggal waktu Indonesia
     *
     */
    public static function formatDateTime($datetime, string $format = 'd/m/Y H:i'): string
    {
        return self::formatDate($datetime, $format);
    }

    /**
     * Periksa apakah pelunasan dapat diedit
     * Hanya status pending yang dapat diedit
     *
     */
    public static function isEditable(TrsPelunasan $pelunasan): bool
    {
        return $pelunasan->{TrsPelunasan::FIELD_STS} === 'pending';
    }

    /**
     * Periksa apakah pelunasan dapat disetujui
     * Hanya status pending yang dapat disetujui atau ditolak
     *
     */
    public static function isApprovable(TrsPelunasan $pelunasan): bool
    {
        return $pelunasan->{TrsPelunasan::FIELD_STS} === 'pending';
    }

    /**
     * Periksa apakah pengguna dapat menyetujui pelunasan
     * Periksa status dan peran pengguna sekaligus
     *
     */
    public static function canApprove(TrsPelunasan $pelunasan, string $userRole): bool
    {

        if (! self::isApprovable($pelunasan)) {
            return false;
        }

        $approverRoles = [
            KoperasiConstants::ROLE_KETUA_ADMIN,
            KoperasiConstants::ROLE_ADMIN_KREDIT,
            KoperasiConstants::ROLE_KETUA_UMUM,
        ];

        return in_array($userRole, $approverRoles);
    }

    /**
     * Dapatkan aksi yang tersedia untuk pelunasan berdasarkan status dan peran pengguna
     *
     */
    public static function getAvailableActions(TrsPelunasan $pelunasan, string $userRole): array
    {
        $actions = [];
        $status = $pelunasan->{TrsPelunasan::FIELD_STS};

        $actions[] = 'view';

        if (self::isEditable($pelunasan) && $userRole === KoperasiConstants::ROLE_ANGGOTA) {
            $actions[] = 'edit';
        }

        if (self::canApprove($pelunasan, $userRole)) {
            $actions[] = 'approve';
            $actions[] = 'reject';
        }

        return $actions;
    }

    /**
     * Dapatkan markup HTML tombol aksi
     *
     */
    public static function getActionButtons(TrsPelunasan $pelunasan, string $userRole, string $baseUrl = ''): string
    {
        $actions = self::getAvailableActions($pelunasan, $userRole);
        $buttons = [];
        $idTransaksi = htmlspecialchars($pelunasan->{TrsPelunasan::FIELD_ID_TRANSAKSI});

        foreach ($actions as $action) {
            switch ($action) {
                case 'view':
                    $buttons[] = "<a href=\"{$baseUrl}/show/{$idTransaksi}\" class=\"btn btn-sm btn-info\">
                        <i class=\"bi bi-eye\"></i> Lihat
                    </a>";
                    break;

                case 'edit':
                    $buttons[] = "<a href=\"{$baseUrl}/edit/{$idTransaksi}\" class=\"btn btn-sm btn-warning\">
                        <i class=\"bi bi-pencil\"></i> Edit
                    </a>";
                    break;

                case 'approve':
                    $buttons[] = "<button type=\"button\" class=\"btn btn-sm btn-success\"
                        onclick=\"approveAction('{$idTransaksi}')\">
                        <i class=\"bi bi-check-circle\"></i> Setujui
                    </button>";
                    break;

                case 'reject':
                    $buttons[] = "<button type=\"button\" class=\"btn btn-sm btn-danger\"
                        onclick=\"rejectAction('{$idTransaksi}')\">
                        <i class=\"bi bi-x-circle\"></i> Tolak
                    </button>";
                    break;
            }
        }

        return implode(' ', $buttons);
    }

    /**
     * Dapatkan riwayat persetujuan pelunasan dari syslog
     *
     */
    public static function getApprovalHistory(TrsPelunasan $pelunasan, string $dmenu): array
    {

        if (!$pelunasan || $pelunasan->sts === 'pending') {
            return [];
        }

        if (!in_array($pelunasan->sts, ['approve', 'rejected'])) {
            return [];
        }

        $rawApprovalHistory = DB::table('sys_log')
            ->leftJoin('users', 'users.username', '=', 'sys_log.username')
            ->select([
                'sys_log.*',
                'users.firstname',
                'users.lastname',
            ])
            ->whereIn('sys_log.dmenu', ['KOP405', $dmenu])
            ->where('sys_log.description', 'like', "%{$pelunasan->nomor_pinjaman}%")
            ->whereIn('sys_log.tipe', ['A'])
            ->orderBy('sys_log.created_at', 'desc')
            ->first();

        $catatan = null;
        $adminName = $pelunasan->user_update ?? 'System';

        if ($rawApprovalHistory) {

            if (!empty($rawApprovalHistory->firstname) || !empty($rawApprovalHistory->lastname)) {
                $adminName = trim(($rawApprovalHistory->firstname ?? '') . ' ' . ($rawApprovalHistory->lastname ?? ''));
            } else {
                $adminName = $rawApprovalHistory->username ?? 'System';
            }

            if (preg_match('/- Catatan: (.+)$/', $rawApprovalHistory->description, $matches)) {
                $catatan = trim($matches[1]);
            }
        }

        return [
            'status' => $pelunasan->sts,
            'admin_name' => $adminName,
            'approval_date' => $pelunasan->updated_at,
            'formatted_date' => \Carbon\Carbon::parse($pelunasan->updated_at)->format('d M Y, H:i'),
            'catatan' => $catatan,
            'badge_class' => $pelunasan->sts === 'approve' ? 'bg-success' : 'bg-danger',
            'badge_text' => $pelunasan->sts === 'approve' ? 'Disetujui' : 'Ditolak',
            'icon_class' => $pelunasan->sts === 'approve' ? 'fa-check-circle' : 'fa-times-circle',
        ];
    }

    /**
     * Get approval history collection from syslog for admin view
     * Returns collection of approval logs formatted by ApprovalHistoryHelper
     *
     * @param string $nomorPinjaman Nomor pinjaman to search for
     * @param string $dmenu Current dmenu for syslog search
     * @return \Illuminate\Support\Collection Collection of formatted approval history
     */
    public static function getApprovalHistoryCollection(string $nomorPinjaman, string $dmenu)
    {
        $rawApprovalHistory = DB::table('sys_log')
            ->leftJoin('users', 'users.username', '=', 'sys_log.username')
            ->select([
                'sys_log.*',
                'users.firstname',
                'users.lastname',
            ])
            ->where('sys_log.dmenu', $dmenu)
            ->where('sys_log.description', 'like', "%{$nomorPinjaman}%")
            ->whereIn('sys_log.tipe', ['A', 'U'])
            ->orderBy('sys_log.created_at', 'desc')
            ->get();

        return \App\Helpers\Koperasi\ApprovalHistoryHelper::format($rawApprovalHistory);
    }
}
