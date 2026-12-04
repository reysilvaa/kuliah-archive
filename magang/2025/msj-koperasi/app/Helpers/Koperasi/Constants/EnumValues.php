<?php

namespace App\Helpers\Koperasi\Constants;

use Illuminate\Support\Facades\DB;

class EnumValues
{
    private static array $cache = [];

    public static function get(string $type, mixed $param1 = null, mixed $param2 = null): mixed
    {
        return match ($type) {
            'simpanan_wajib' => self::getCachedValue('simpanan_wajib', fn () => (float) self::getEnumValueDirect(KoperasiConstants::ENUM_SIMPANAN, $param1 ?? 25000, 'Wajib')),
            'simpanan_pokok' => self::getCachedValue('simpanan_pokok', fn () => (float) self::getEnumValueDirect(KoperasiConstants::ENUM_SIMPANAN, $param1 ?? 50000, 'Pokok')),
            'max_topup_cicilan' => self::getCachedValue('max_topup_cicilan', fn () => (int) self::getEnumValueDirect(KoperasiConstants::ENUM_MAX_TOPUP_CICILAN, $param1 ?? 2)),
            'max_topup_cicilan_admin' => self::getCachedValue('max_topup_cicilan_admin', fn () => (int) self::getEnumValueDirect(KoperasiConstants::ENUM_MAX_TOPUP_CICILAN_ADMIN, $param1 ?? 2)),
            'nominal_per_paket' => self::getCachedValue('nominal_per_paket', fn () => (float) self::getEnumValueDirect(KoperasiConstants::ENUM_NOMINAL_PER_PAKET, $param1 ?? 500000)),
            'bunga_per_bulan' => self::getCachedValue('bunga_per_bulan', fn () => (float) self::getEnumValueDirect(KoperasiConstants::ENUM_BUNGA_PER_BULAN, $param1 ?? 1.0)),
            'shu_simpanan' => self::getCachedValue('shu_simpanan', fn () => (float) self::getEnumValueDirect(KoperasiConstants::ENUM_SHU_SIMPANAN, $param1 ?? 40.0)),
            'shu_bunga' => self::getCachedValue('shu_bunga', fn () => (float) self::getEnumValueDirect(KoperasiConstants::ENUM_SHU_BUNGA, $param1 ?? 35.0)),
            'final_approval_level' => self::getCachedValue('final_approval_level', fn () => (int) self::getEnumValueDirect(KoperasiConstants::ENUM_FINAL_APPROVAL_LEVEL, $param1 ?? 3)),
            'paket_stock' => self::getCachedValue('paket_stock', fn () => (int) self::getEnumValueDirect(KoperasiConstants::ENUM_PAKET, $param1 ?? 0)),
            'max_paket_anggota' => self::getCachedValue('max_paket_anggota', fn () => (int) self::getEnumValueDirect(KoperasiConstants::ENUM_MAX_PAKET_ANGGOTA, $param1 ?? 40)),
            'tenor_options' => self::getCachedValue('tenor_options', fn () => self::getEnumOptionsDirect(KoperasiConstants::ENUM_TENOR, $param1 ?? true)),
            'jenis_pengajuan_options' => self::getCachedValue('jenis_pengajuan_options', fn () => self::getEnumOptionsDirect(KoperasiConstants::ENUM_JENIS_PENGAJUAN, $param1 ?? true)),

            'tenor_value' => self::getCachedValue("tenor_value_{$param1}", function () use ($param1) {
                $tenorData = DB::table('sys_enum')
                    ->where('idenum', KoperasiConstants::ENUM_TENOR)
                    ->where('name', $param1)
                    ->where('isactive', KoperasiConstants::VALUE_ACTIVE)
                    ->first();

                return $tenorData ? (int) $tenorData->name : null;
            }),

            default => throw new \InvalidArgumentException("Unknown type: {$type}")
        };
    }

    private static function getEnumValueDirect(string $idenum, $defaultValue = null, ?string $valueFilter = null)
    {
        $query = DB::table('sys_enum')
            ->where('idenum', $idenum)
            ->where('isactive', KoperasiConstants::VALUE_ACTIVE);

        if ($valueFilter !== null) {
            $query->where('value', $valueFilter);
        }

        $value = $query->value('name');

        return $value !== null ? $value : $defaultValue;
    }

    private static function getEnumOptionsDirect(string $idenum, bool $activeOnly = true): array
    {
        $query = DB::table('sys_enum')->where('idenum', $idenum);

        if ($activeOnly) {
            $query->where('isactive', KoperasiConstants::VALUE_ACTIVE);
        }

        return $query->orderBy('name')->get(['name as value', 'value as name'])->toArray();
    }

    private static function getCachedValue(string $key, callable $callback): mixed
    {
        if (! isset(self::$cache[$key])) {
            self::$cache[$key] = $callback();
        }

        return self::$cache[$key];
    }

    public static function clearCache(?string $key = null): void
    {
        if ($key) {
            unset(self::$cache[$key]);
        } else {
            self::$cache = [];
        }
    }

    public static function update(string $type, mixed $value, string $username): bool
    {
        return match ($type) {
            'paket_stock' => self::updatePackageStock((int) $value, $username),
            default => throw new \InvalidArgumentException("Unknown update type: {$type}")
        };
    }

    private static function updatePackageStock(int $stock, string $username): bool
    {
        $safeStock = max(0, $stock);

        $result = DB::table('sys_enum')
            ->where('idenum', KoperasiConstants::ENUM_PAKET)
            ->where('isactive', KoperasiConstants::VALUE_ACTIVE)
            ->update([
                'name' => (string) $safeStock,
                'value' => 'Paket: '.$safeStock,
                'updated_at' => now(),
                'user_update' => $username,
            ]);

        self::clearCache('paket_stock');

        return $result;
    }
}
