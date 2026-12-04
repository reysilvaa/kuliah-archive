<?php

namespace Database\Factories;

use App\Models\TrsShu;
use App\Models\MstAnggota;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TrsShu>
 */
class TrsShuFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = TrsShu::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $simpananTotal = $this->faker->numberBetween(1000000, 10000000);
        $bungaTotal = $this->faker->numberBetween(500000, 5000000);

        // Berdasarkan enum: shuprs 0.45 untuk simpanan, 0.35 untuk bunga
        $persenSimpanan = 0.45; // 45%
        $persenBunga = 0.35;    // 35%

        $hasilPersenSimpanan = $simpananTotal * $persenSimpanan;
        $hasilPersenBunga = $bungaTotal * $persenBunga;
        $totalShu = $hasilPersenSimpanan + $hasilPersenBunga;

        return [
            'periode' => date('m') . date('Y'),
            'nik' => $this->faker->numerify('##########'),
            'simpanan_total' => $simpananTotal,
            'bunga_total' => $bungaTotal,
            'hasil_persen_simpanan' => $hasilPersenSimpanan,
            'hasil_persen_bunga' => $hasilPersenBunga,
            'total_shu' => $totalShu,
            'isactive' => '1',
            'user_create' => 'system',
            'user_update' => null,
        ];
    }

    /**
     * Create SHU for specific member.
     */
    public function forMember(MstAnggota $anggota): static
    {
        return $this->state(fn(array $attributes) => [
            'nik' => $anggota->nik,
        ]);
    }

    /**
     * Create SHU for specific period.
     */
    public function forPeriod(string $period): static
    {
        return $this->state(fn(array $attributes) => [
            'periode' => $period,
        ]);
    }

    /**
     * Create SHU with specific amounts.
     */
    public function withAmounts(float $simpananTotal, float $bungaTotal): static
    {
        return $this->state(function (array $attributes) use ($simpananTotal, $bungaTotal) {
            $persenSimpanan = 0.45; // 45%
            $persenBunga = 0.35;    // 35%

            $hasilPersenSimpanan = $simpananTotal * $persenSimpanan;
            $hasilPersenBunga = $bungaTotal * $persenBunga;
            $totalShu = $hasilPersenSimpanan + $hasilPersenBunga;

            return [
                'simpanan_total' => $simpananTotal,
                'bunga_total' => $bungaTotal,
                'hasil_persen_simpanan' => $hasilPersenSimpanan,
                'hasil_persen_bunga' => $hasilPersenBunga,
                'total_shu' => $totalShu,
            ];
        });
    }

    /**
     * Create SHU with custom percentages.
     */
    public function withPercentages(float $persenSimpanan, float $persenBunga): static
    {
        return $this->state(function (array $attributes) use ($persenSimpanan, $persenBunga) {
            $simpananTotal = $attributes['simpanan_total'];
            $bungaTotal = $attributes['bunga_total'];

            $hasilPersenSimpanan = $simpananTotal * $persenSimpanan;
            $hasilPersenBunga = $bungaTotal * $persenBunga;
            $totalShu = $hasilPersenSimpanan + $hasilPersenBunga;

            return [
                'hasil_persen_simpanan' => $hasilPersenSimpanan,
                'hasil_persen_bunga' => $hasilPersenBunga,
                'total_shu' => $totalShu,
            ];
        });
    }

    /**
     * Indicate that the SHU is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn(array $attributes) => [
            'isactive' => '0',
        ]);
    }
}
