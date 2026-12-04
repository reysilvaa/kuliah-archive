<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = User::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Generate realistic Indonesian names
        $gender = $this->faker->randomElement(['male', 'female']);
        $firstName = $gender === 'male'
            ? $this->generateIndonesianMaleFirstName()
            : $this->generateIndonesianFemaleFirstName();
        $lastName = $this->generateIndonesianLastName();

        // Generate realistic Indonesian address
        $address = $this->generateIndonesianAddress();

        // Generate realistic Indonesian city
        $city = $this->faker->randomElement([
            'Jakarta', 'Surabaya', 'Bandung', 'Bekasi', 'Medan', 'Tangerang', 'Depok', 'Semarang',
            'Palembang', 'Makassar', 'Bogor', 'Batam', 'Bandar Lampung', 'Malang', 'Yogyakarta',
        ]);

        // Generate realistic postal code (5 digits)
        $postal = $this->faker->numerify('#####');

        // Generate username from name (max 20 chars)
        $cleanName = strtolower(str_replace(' ', '', $firstName.$lastName));
        $randomSuffix = $this->faker->numberBetween(10, 99);
        $username = substr($cleanName, 0, 18 - strlen((string) $randomSuffix)).(string) $randomSuffix;

        return [
            'username' => $username,
            'firstname' => $firstName,
            'lastname' => $lastName,
            'email' => $this->faker->unique()->safeEmail(),
            'password' => bcrypt('password'), // Default password
            'address' => $address,
            'city' => $city,
            'country' => 'Indonesia',
            'postal' => $postal,
            'about' => $this->faker->randomElement([
                'Anggota koperasi yang aktif dalam kegiatan simpan pinjam.',
                'Bergabung dengan koperasi untuk meningkatkan kesejahteraan keluarga.',
                'Percaya pada sistem koperasi sebagai solusi ekonomi kerakyatan.',
                'Aktif dalam program pengembangan usaha mikro koperasi.',
                'Mendukung penuh visi misi koperasi untuk kemajuan bersama.',
            ]),
            'idroles' => $this->faker->randomElement(['anggot', 'kadmin', 'akredt', 'atrans', 'ketuum']), // Role sesuai sys_enum approval_roles
            'image' => 'noimage.png',
            'isactive' => '1',
            'user_create' => 'system',
            'user_update' => null,
        ];
    }

    /**
     * Generate realistic Indonesian male first names
     */
    private function generateIndonesianMaleFirstName(): string
    {
        return $this->faker->randomElement([
            'Ahmad', 'Muhammad', 'Abdul', 'Agus', 'Andi', 'Budi', 'Dedi', 'Eko', 'reynald', 'Fajar', 'Hadi',
            'Indra', 'Joko', 'Kurnia', 'Lukman', 'Made', 'Nur', 'faiq', 'Oka', 'Putu', 'Rizki', 'Slamet',
            'Teguh', 'Umar', 'Wahyu', 'Yudi', 'Zulkifli', 'Arif', 'Bambang', 'Candra', 'Dwi', 'Eri',
        ]);
    }

    /**
     * Generate realistic Indonesian female first names
     */
    private function generateIndonesianFemaleFirstName(): string
    {
        return $this->faker->randomElement([
            'Siti', 'Sri', 'Dewi', 'Rina', 'Maya', 'Indah', 'Lestari', 'Fitri', 'Ayu', 'Ratna',
            'Wulan', 'Sari', 'Diah', 'Eka', 'Novi', 'Yuni', 'Tri', 'Dwi', 'Lia', 'Nita',
            'Putri', 'Anggun', 'Bella', 'Citra', 'Diana', 'Elsa', 'Farah', 'Gita', 'Hana', 'Ira',
        ]);
    }

    /**
     * Generate realistic Indonesian last names
     */
    private function generateIndonesianLastName(): string
    {
        return $this->faker->randomElement([
            'Santoso', 'Wijaya', 'Kurniawan', 'Sari', 'Pratama', 'Utama', 'Putra', 'Wibowo', 'Setiawan', 'Hidayat',
            'Rahman', 'Hakim', 'Susanto', 'Gunawan', 'Permana', 'Nugroho', 'Saputra', 'Handoko', 'Firmansyah', 'Suryadi',
            'Purnomo', 'Widodo', 'Mahendra', 'Sugiarto', 'Pranoto', 'Wardana', 'Kusuma', 'Ananda', 'Surya', 'Adiputra',
            'Dewi', 'Wati', 'Ningrum', 'Utami', 'Lestari', 'Maharani', 'Puspita', 'Rahayu', 'Safitri', 'Handayani',
        ]);
    }

    /**
     * Generate realistic Indonesian address
     */
    private function generateIndonesianAddress(): string
    {
        $streets = [
            'Jl. Merdeka', 'Jl. Sudirman', 'Jl. Thamrin', 'Jl. Gatot Subroto', 'Jl. Ahmad Yani',
            'Jl. Diponegoro', 'Jl. Veteran', 'Jl. Pahlawan', 'Jl. Kartini', 'Jl. Pemuda',
            'Jl. Raya Bogor', 'Jl. Kebon Jeruk', 'Jl. Cikini', 'Jl. Menteng', 'Jl. Kemang',
        ];

        $street = $this->faker->randomElement($streets);
        $number = $this->faker->numberBetween(1, 999);
        $rt = $this->faker->numberBetween(1, 15);
        $rw = $this->faker->numberBetween(1, 10);

        return "{$street} No. {$number}, RT {$rt}/RW {$rw}";
    }

    /**
     * Indicate that the user is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'isactive' => '0',
        ]);
    }

    /**
     * Indicate that the user is an admin (Ketua Admin).
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'idroles' => 'kadmin', // Ketua Admin
        ]);
    }

    /**
     * Indicate that the user is a member (Anggota).
     */
    public function member(): static
    {
        return $this->state(fn (array $attributes) => [
            'idroles' => 'anggot', // Anggota
        ]);
    }

    /**
     * Indicate that the user is a credit admin.
     */
    public function creditAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'idroles' => 'akredt', // Admin Kredit
        ]);
    }

    /**
     * Indicate that the user is a transfer admin.
     */
    public function transferAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'idroles' => 'atrans', // Admin Transfer
        ]);
    }

    /**
     * Indicate that the user is a chairman.
     */
    public function chairman(): static
    {
        return $this->state(fn (array $attributes) => [
            'idroles' => 'ketuum', // Ketua Umum
        ]);
    }
}
