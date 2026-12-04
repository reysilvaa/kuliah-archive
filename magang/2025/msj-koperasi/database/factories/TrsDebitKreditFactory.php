<?php

namespace Database\Factories;

use App\Models\TrsDebitKredit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TrsDebitKredit>
 */
class TrsDebitKreditFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = TrsDebitKredit::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = $this->faker->randomElement(['DEBIT', 'KREDIT']);

        return [
            'id_transaksi' => 'TRX-' . date('Y') . '-' . $this->faker->unique()->numerify('######'),
            'tanggal' => $this->faker->dateTimeBetween('-1 year', 'now'),
            'type' => $type,
            'nominal' => $this->faker->numberBetween(100000, 10000000),
            'keterangan' => $this->generateKeterangan($type),
            'bukti_foto' => $this->faker->optional()->imageUrl(640, 480, 'business'),
            'isactive' => '1',
            'created_at' => $this->faker->dateTimeBetween('-1 year', 'now'),
            'updated_at' => $this->faker->dateTimeBetween('-1 year', 'now'),
            'user_create' => 'system',
            'user_update' => null,
        ];
    }

    /**
     * Generate keterangan based on transaction type.
     */
    private function generateKeterangan(string $type): string
    {
        if ($type === 'DEBIT') {
            return $this->faker->randomElement([
                'Penerimaan simpanan anggota',
                'Penerimaan angsuran pinjaman',
                'Penerimaan bunga pinjaman',
                'Penerimaan denda keterlambatan',
                'Penerimaan modal awal',
                'Penerimaan hibah',
            ]);
        } else {
            return $this->faker->randomElement([
                'Pencairan pinjaman anggota',
                'Pembayaran SHU',
                'Biaya operasional',
                'Biaya administrasi',
                'Biaya maintenance sistem',
                'Biaya promosi',
            ]);
        }
    }

    /**
     * Indicate that the transaction is debit.
     */
    public function debit(): static
    {
        return $this->state(fn(array $attributes) => [
            'type' => 'DEBIT',
            'keterangan' => $this->generateKeterangan('DEBIT'),
        ]);
    }

    /**
     * Indicate that the transaction is credit.
     */
    public function credit(): static
    {
        return $this->state(fn(array $attributes) => [
            'type' => 'KREDIT',
            'keterangan' => $this->generateKeterangan('KREDIT'),
        ]);
    }

    /**
     * Create transaction with specific amount.
     */
    public function withAmount(float $amount): static
    {
        return $this->state(fn(array $attributes) => [
            'nominal' => $amount,
        ]);
    }

    /**
     * Create transaction for specific date.
     */
    public function forDate(string $date): static
    {
        return $this->state(fn(array $attributes) => [
            'tanggal' => $date,
        ]);
    }

    /**
     * Create transaction with proof photo.
     */
    public function withProof(): static
    {
        return $this->state(fn(array $attributes) => [
            'bukti_foto' => 'storage/transaksi/' . $this->faker->uuid() . '.jpg',
        ]);
    }

    /**
     * Create transaction with specific description.
     */
    public function withDescription(string $description): static
    {
        return $this->state(fn(array $attributes) => [
            'keterangan' => $description,
        ]);
    }

    /**
     * Indicate that the transaction is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn(array $attributes) => [
            'isactive' => '0',
        ]);
    }
}
