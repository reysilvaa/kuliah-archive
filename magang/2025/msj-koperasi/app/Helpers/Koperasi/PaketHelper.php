<?php

namespace App\Helpers\Koperasi;

use App\Helpers\Format_Helper;
use App\Helpers\Koperasi\Constants\EnumValues;
use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Models\TrsDebitKredit;
use App\Models\TrsPinjaman;
use Illuminate\Support\Facades\DB;

class PaketHelper
{
    public static function get(): int
    {
        return EnumValues::get('paket_stock');
    }

    public static function update(int $value, string $username, string $operation = KoperasiConstants::PACKAGE_OP_SET): bool
    {
        $newStock = match ($operation) {
            KoperasiConstants::PACKAGE_OP_SET => max(0, $value),
            KoperasiConstants::PACKAGE_OP_REDUCE => max(0, self::get() - $value),
            KoperasiConstants::PACKAGE_OP_INCREASE => self::get() + $value,
            default => throw new \InvalidArgumentException("Unknown operation: {$operation}")
        };

        return EnumValues::update('paket_stock', $newStock, $username);
    }

    public static function validate(int $requested): array
    {
        $available = self::get();
        $valid = $requested <= $available;

        return [
            'valid' => $valid,
            'message' => $valid ? 'Paket Mencukupi' : "Paket tidak mencukupi! Paket saat ini: {$available}, yang dibutuhkan: {$requested}",
            'available' => $available,
            'requested' => $requested,
            'shortage' => $valid ? 0 : $requested - $available,
        ];
    }

    public static function calculate(string $type, $period = null, bool $cumulative = true): int|float
    {
        $nominalPerPaket = self::getNominalPerPaket();

        return match ($type) {
            'balance' => self::getTransactionSum('debit', $period, $cumulative) -
                        self::getTransactionSum('kredit', $period, $cumulative),

            'stock_from_balance' => (int) floor(self::calculate('balance', $period, $cumulative) / $nominalPerPaket),

            'used_packages' => (int) floor(self::getUsedAmount($period) / $nominalPerPaket),

            'available_packages' => max(0, self::calculate('stock_from_balance', $period) - self::calculate('used_packages', $period)),

            default => throw new \InvalidArgumentException("Unknown type: {$type}")
        };
    }

    public static function getStatistics($period = null): array
    {
        $debitMonthly = self::getTransactionSum('debit', $period, false);
        $kreditMonthly = self::getTransactionSum('kredit', $period, false);
        $debitCumulative = self::getTransactionSum('debit', $period, true);
        $kreditCumulative = self::getTransactionSum('kredit', $period, true);

        $nominalPerPaket = self::getNominalPerPaket();
        $usedPackages = self::calculate('used_packages', $period);
        $availablePackages = max(0, (int) floor(($debitCumulative - $kreditCumulative) / $nominalPerPaket) - $usedPackages);

        $data = [
            'debit_bulan_ini' => $debitMonthly,
            'kredit_bulan_ini' => $kreditMonthly,
            'saldo_bulan_ini' => $debitMonthly - $kreditMonthly,
            'debit_kumulatif' => $debitCumulative,
            'kredit_kumulatif' => $kreditCumulative,
            'saldo_kumulatif' => $debitCumulative - $kreditCumulative,
            'nominal_per_paket' => $nominalPerPaket,
            'paket_tersedia' => $availablePackages,
            'paket_terpakai' => $usedPackages,
        ];

        $data['formatted'] = self::formatCurrency($data);

        return $data;
    }

    private static function getNominalPerPaket(): float
    {
        return EnumValues::get('nominal_per_paket');
    }

    private static function getTransactionSum(string $type, $period, bool $cumulative): float
    {
        $transactionType = $type === 'debit'
            ? KoperasiConstants::TRANSACTION_TYPE_DEBIT
            : KoperasiConstants::TRANSACTION_TYPE_KREDIT;

        $query = DB::table(TrsDebitKredit::TABLE)
            ->where(TrsDebitKredit::FIELD_TYPE, $transactionType)
            ->where(TrsDebitKredit::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE);

        if ($period) {
            $operator = $cumulative ? '<=' : '=';
            $query->where(DB::raw('DATE_FORMAT('.TrsDebitKredit::FIELD_TANGGAL.', "%Y-%m")'), $operator, $period);
        }

        return (float) ($query->sum(TrsDebitKredit::FIELD_NOMINAL) ?? 0);
    }

    private static function getUsedAmount($period): float
    {
        return (float) DB::table(TrsPinjaman::TABLE)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->when($period, function ($query, $period) {
                $query->where(DB::raw('DATE_FORMAT('.TrsPinjaman::FIELD_TANGGAL_PENGAJUAN.', "%Y-%m")'), '<=', $period);
            })
            ->sum(TrsPinjaman::FIELD_NOMINAL_PINJAMAN) ?? 0;
    }

    private static function formatCurrency(array $values): array
    {
        $formatter = new Format_Helper;
        $formatted = [];

        foreach ($values as $key => $value) {
            if (is_numeric($value)) {
                $formatted[$key] = $formatter->CurrencyFormat($value);
            }
        }

        return $formatted;
    }
}
