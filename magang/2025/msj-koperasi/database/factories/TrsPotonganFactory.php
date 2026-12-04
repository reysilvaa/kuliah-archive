<?php

namespace Database\Factories;

use App\Models\MstAnggota;
use App\Models\TrsPotongan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TrsPotongan>
 */
class TrsPotonganFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = TrsPotongan::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Berdasarkan sys_enum simpanan: 25000 (Wajib), 50000 (Pokok)
        $simpanan = $this->faker->randomElement([25000, 50000]); // Sesuai enum simpanan
        $cicilanPinjaman = $this->faker->numberBetween(0, 2000000);
        $totalPotongan = $simpanan + $cicilanPinjaman;

        return [
            'periode' => date('m').date('Y'),
            'nik' => $this->faker->numerify('##########'),
            'simpanan' => $simpanan,
            'cicilan_pinjaman' => $cicilanPinjaman,
            'angsuran_ke' => $this->faker->numberBetween(1, 12), // Fixed field name
            'total_potongan' => $totalPotongan,
            'keterangan' => $this->faker->randomElement([
                'Potongan simpanan wajib bulanan',
                'Potongan simpanan pokok dan cicilan pinjaman',
                'Potongan simpanan sukarela',
                'Potongan cicilan pinjaman modal usaha',
                'Potongan simpanan wajib dan sukarela',
                'Potongan angsuran pinjaman konsumtif',
                'Potongan simpanan hari raya',
                'Potongan cicilan pinjaman pendidikan',
            ]),
            'isactive' => '1',
            'user_create' => 'system',
            'user_update' => null,
        ];
    }

    /**
     * Create potongan for specific member.
     */
    public function forMember(MstAnggota $anggota): static
    {
        return $this->state(fn (array $attributes) => [
            'nik' => $anggota->nik,
        ]);
    }

    /**
     * Create potongan for specific period.
     */
    public function forPeriod(string $period): static
    {
        return $this->state(fn (array $attributes) => [
            'periode' => $period,
        ]);
    }

    /**
     * Create potongan with only simpanan (no loan installment).
     */
    public function simpananOnly(): static
    {
        return $this->state(function (array $attributes) {
            // Sesuai enum: 25000 (Wajib) atau 50000 (Pokok)
            $simpanan = $this->faker->randomElement([25000, 50000]);

            return [
                'simpanan' => $simpanan,
                'cicilan_pinjaman' => 0,
                'total_potongan' => $simpanan,
                'keterangan' => $simpanan == 25000 ? 'Potongan simpanan wajib' : 'Potongan simpanan pokok',
            ];
        });
    }

    /**
     * Create potongan with loan installment.
     */
    public function withLoanInstallment(?float $installmentAmount = null): static
    {
        return $this->state(function (array $attributes) use ($installmentAmount) {
            $simpanan = $attributes['simpanan'];
            $cicilanPinjaman = $installmentAmount ?? $this->faker->numberBetween(500000, 2000000);
            $totalPotongan = $simpanan + $cicilanPinjaman;

            return [
                'cicilan_pinjaman' => $cicilanPinjaman,
                'total_potongan' => $totalPotongan,
                'keterangan' => 'Potongan simpanan dan cicilan pinjaman',
            ];
        });
    }

    /**
     * Create potongan with specific installment number.
     */
    public function installmentNumber(int $number): static
    {
        return $this->state(fn (array $attributes) => [
            'angsuran_ke' => $number, // Fixed field name
        ]);
    }

    /**
     * Create potongan with specific amounts.
     */
    public function withAmounts(float $simpanan, float $cicilanPinjaman): static
    {
        return $this->state(fn (array $attributes) => [
            'simpanan' => $simpanan,
            'cicilan_pinjaman' => $cicilanPinjaman,
            'total_potongan' => $simpanan + $cicilanPinjaman,
        ]);
    }

    /**
     * Create potongan with description.
     */
    public function withDescription(string $description): static
    {
        return $this->state(fn (array $attributes) => [
            'keterangan' => $description,
        ]);
    }

    /**
     * Indicate that the potongan is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'isactive' => '0',
        ]);
    }
}
