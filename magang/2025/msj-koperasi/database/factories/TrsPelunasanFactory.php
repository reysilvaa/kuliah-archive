<?php

namespace Database\Factories;

use App\Models\MstAnggota;
use App\Models\TrsPelunasan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TrsPelunasan>
 */
class TrsPelunasanFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = TrsPelunasan::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_transaksi' => $this->faker->unique()->numberBetween(1000000, 9999999), // Changed to integer
            'nomor_pinjaman' => 'PJM-'.date('Y').'-'.$this->faker->numerify('######'),
            'nik' => $this->faker->numerify('##########'),
            'periode' => date('m').date('Y'),
            'nominal' => $this->faker->numberBetween(1000000, 50000000),
            'bukti' => $this->faker->optional()->imageUrl(640, 480, 'business'),
            'sts' => $this->faker->randomElement(['pending', 'approve', 'rejected']),
            'isactive' => '1',
            'created_at' => $this->faker->dateTimeBetween('-6 months', 'now'),
            'updated_at' => $this->faker->dateTimeBetween('-6 months', 'now'),
            'user_create' => 'system',
            'user_update' => null,
        ];
    }

    /**
     * Indicate that the pelunasan is pending.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'sts' => 'pending',
        ]);
    }

    /**
     * Indicate that the pelunasan is approved.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'sts' => 'approve',
        ]);
    }

    /**
     * Indicate that the pelunasan is rejected.
     */
    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'sts' => 'rejected',
        ]);
    }

    /**
     * Create pelunasan for specific member.
     */
    public function forMember(MstAnggota $anggota): static
    {
        return $this->state(fn (array $attributes) => [
            'nik' => $anggota->nik,
        ]);
    }

    /**
     * Create pelunasan for specific loan number.
     */
    public function forLoan(string $nomorPinjaman): static
    {
        return $this->state(fn (array $attributes) => [
            'nomor_pinjaman' => $nomorPinjaman,
        ]);
    }

    /**
     * Create pelunasan for specific period.
     */
    public function forPeriod(string $period): static
    {
        return $this->state(fn (array $attributes) => [
            'periode' => $period,
        ]);
    }

    /**
     * Create pelunasan with specific amount.
     */
    public function withAmount(float $amount): static
    {
        return $this->state(fn (array $attributes) => [
            'nominal' => $amount,
        ]);
    }

    /**
     * Create pelunasan with proof document.
     */
    public function withProof(): static
    {
        return $this->state(fn (array $attributes) => [
            'bukti' => 'storage/pelunasan/'.$this->faker->uuid().'.jpg',
        ]);
    }
}
