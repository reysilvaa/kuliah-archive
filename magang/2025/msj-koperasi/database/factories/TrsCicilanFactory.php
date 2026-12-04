<?php

namespace Database\Factories;

use App\Models\TrsCicilan;
use App\Models\TrsPinjaman;
use App\Models\MstAnggota;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TrsCicilan>
 */
class TrsCicilanFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = TrsCicilan::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Simulasi perhitungan cicilan sesuai rumus bunga flat
        $jumlahPinjaman = $this->faker->numberBetween(2500000, 10000000); // 5-20 paket
        $tenorBulan = $this->faker->randomElement([6, 10, 12]);
        $angsuranKe = $this->faker->numberBetween(1, $tenorBulan);

        // Perhitungan sesuai rumus:
        // 1. Pokok per bulan: P = Jumlah Pinjaman / Tenor
        $pokokPerBulan = $jumlahPinjaman / $tenorBulan;

        // 2. Bunga per bulan (flat): B = Jumlah Pinjaman × 1%
        $bungaRate = 0.01; // 1% dari sys_enum
        $bungaPerBulan = $jumlahPinjaman * $bungaRate;

        // 3. Nominal pokok berdasarkan angsuran ke berapa
        if ($angsuranKe < $tenorBulan) {
            // Angsuran 1 s/d (n-1): Ai = P + B
            $nominalPokok = $pokokPerBulan;
        } else {
            // Angsuran terakhir: An = (Jumlah Pinjaman - (P × (n-1))) + B
            $pokokSudahDibayar = $pokokPerBulan * ($tenorBulan - 1);
            $nominalPokok = $jumlahPinjaman - $pokokSudahDibayar;
        }

        $bungaRp = $bungaPerBulan;
        $totalAngsuran = $nominalPokok + $bungaRp;

        // Create a fake nomor_pinjaman to avoid factory dependency issues
        $nomorPinjaman = 'PJM-' . date('Y') . '-' . $this->faker->numerify('######');
        $nikAnggota = $this->faker->numerify('##########');

        return [
            'nomor_pinjaman' => $nomorPinjaman,
            'nik' => $nikAnggota,
            'periode' => date('m') . date('Y'),
            'angsuran_ke' => $angsuranKe,
            'nominal_pokok' => $nominalPokok,
            'bunga_rp' => $bungaRp,
            'total_angsuran' => $totalAngsuran,
            'isbayar' => '0',
            'isactive' => '1',
            'user_create' => 'system',
            'user_update' => null,
        ];
    }

    /**
     * Indicate that the installment is paid.
     */
    public function paid(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'isbayar' => '1',
            ];
        });
    }

    /**
     * Indicate that the installment is unpaid.
     */
    public function unpaid(): static
    {
        return $this->state(fn(array $attributes) => [
            'isbayar' => '0',
        ]);
    }

    /**
     * Indicate that the installment is overdue.
     */
    public function overdue(): static
    {
        return $this->state(fn(array $attributes) => [
            'isbayar' => '0',
        ]);
    }

    /**
     * Create installment for specific loan.
     */
    public function forLoan(TrsPinjaman $pinjaman): static
    {
        return $this->state(fn(array $attributes) => [
            'nomor_pinjaman' => $pinjaman->nomor_pinjaman,
            'nik' => $pinjaman->nik,
        ]);
    }

    /**
     * Create installment with specific installment number.
     */
    public function installmentNumber(int $number): static
    {
        return $this->state(fn(array $attributes) => [
            'angsuran_ke' => $number,
        ]);
    }

    /**
     * Create installment for specific period.
     */
    public function forPeriod(string $period): static
    {
        return $this->state(fn(array $attributes) => [
            'periode' => $period,
        ]);
    }

    /**
     * Create installment with partial payment.
     */
    public function partialPayment(float $amount): static
    {
        return $this->state(fn(array $attributes) => [
            'isbayar' => '1',
        ]);
    }
}
