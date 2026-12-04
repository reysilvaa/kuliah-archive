<?php

namespace Database\Factories;

use App\Models\MstPeriode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\MstPeriode>
 */
class MstPeriodeFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = MstPeriode::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $bulan = str_pad($this->faker->numberBetween(1, 12), 2, '0', STR_PAD_LEFT);
        $tahun = $this->faker->numberBetween(2020, 2025);
        $periode = $bulan . $tahun;

        return [
            'id' => $this->faker->unique()->uuid(),
            'periode_pencairan' => $periode,
            'isactive' => '1',
            'user_create' => 'system',
            'user_update' => null,
        ];
    }

    /**
     * Indicate that the periode is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn(array $attributes) => [
            'isactive' => '0',
        ]);
    }

    /**
     * Create periode for specific month and year.
     */
    public function forMonthYear(int $month, int $year): static
    {
        $bulan = str_pad($month, 2, '0', STR_PAD_LEFT);
        $periode = $bulan . $year;

        return $this->state(fn(array $attributes) => [
            'periode_pencairan' => $periode,
        ]);
    }

    /**
     * Create periode for current month.
     */
    public function currentMonth(): static
    {
        $bulan = str_pad(date('n'), 2, '0', STR_PAD_LEFT);
        $tahun = date('Y');
        $periode = $bulan . $tahun;

        return $this->state(fn(array $attributes) => [
            'periode_pencairan' => $periode,
        ]);
    }

    /**
     * Create periode for next month.
     */
    public function nextMonth(): static
    {
        $nextMonth = date('Y-m-d', strtotime('+1 month'));
        $bulan = str_pad(date('n', strtotime($nextMonth)), 2, '0', STR_PAD_LEFT);
        $tahun = date('Y', strtotime($nextMonth));
        $periode = $bulan . $tahun;

        return $this->state(fn(array $attributes) => [
            'periode_pencairan' => $periode,
        ]);
    }
}
