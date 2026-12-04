<?php

namespace Database\Factories;

use App\Models\MstAnggota;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\MstAnggota>
 */
class MstAnggotaFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = MstAnggota::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Generate realistic Indonesian NIK (Nomor Induk Karyawan)
        // Format: YYYYMMDD### (Tahun lahir + bulan + tanggal + nomor urut)
        $birthDate = $this->faker->dateTimeBetween('-65 years', '-18 years');
        $nikPrefix = $birthDate->format('Ymd');
        $nikSuffix = $this->faker->unique()->numberBetween(100, 999);
        $nik = $nikPrefix.$nikSuffix;

        // Generate realistic Indonesian names
        $gender = $this->faker->randomElement(['L', 'P']);
        $namaLengkap = $gender === 'L'
            ? $this->generateIndonesianMaleName()
            : $this->generateIndonesianFemaleName();

        // Generate realistic Indonesian address
        $alamat = $this->generateIndonesianAddress();

        // Generate realistic Indonesian phone number
        $noTelp = $this->faker->randomElement(['0811', '0812', '0813', '0821', '0822', '0823', '0851', '0852', '0853'])
                .$this->faker->numerify('########');

        // Generate realistic bank account number (10-16 digits)
        $noRekening = $this->faker->numerify('##########');

        // Generate realistic Indonesian KTP number (16 digits)
        $noKtp = $this->generateIndonesianKTP($birthDate, $gender);

        // Generate realistic join date (after birth date, within last 10 years)
        $tanggalBergabung = $this->faker->dateTimeBetween('-10 years', 'now');

        return [
            'nik' => $nik,
            'user_id' => User::factory(),
            'nama_lengkap' => $namaLengkap,
            'jenis_kelamin' => $gender,
            'tanggal_lahir' => $birthDate,
            'no_telp' => $noTelp,
            'alamat' => $alamat,
            'departemen' => $this->faker->randomElement([
                'Teknologi Informasi',
                'Keuangan',
                'Sumber Daya Manusia',
                'Pemasaran',
                'Operasional',
                'Administrasi',
                'Kredit',
                'Simpan Pinjam',
            ]),
            'jabatan' => $this->faker->randomElement([
                'Staff',
                'Senior Staff',
                'Supervisor',
                'Assistant Manager',
                'Manager',
                'Senior Manager',
                'Kepala Bagian',
                'Wakil Direktur',
                'Direktur',
            ]),
            'bagian' => $this->faker->randomElement(['A', 'B', 'C', 'D', 'E']),
            'tanggal_bergabung' => $tanggalBergabung,
            'no_rekening' => $noRekening,
            'nama_bank' => $this->faker->randomElement([
                'Bank Central Asia (BCA)',
                'Bank Negara Indonesia (BNI)',
                'Bank Rakyat Indonesia (BRI)',
                'Bank Mandiri',
                'Bank CIMB Niaga',
                'Bank Danamon',
                'Bank Permata',
                'Bank BTN',
                'Bank Syariah Indonesia (BSI)',
                'Bank Jatim',
            ]),
            'nama_pemilik_rekening' => $namaLengkap,
            'no_ktp' => $noKtp,
            'foto_ktp' => null,
            'isactive' => '1',
            'user_create' => 'system',
            'user_update' => null,
        ];
    }

    /**
     * Generate realistic Indonesian male names
     */
    private function generateIndonesianMaleName(): string
    {
        $firstNames = [
            'Ahmad', 'Muhammad', 'Abdul', 'Agus', 'Andi', 'Budi', 'Dedi', 'Eko', 'Fajar', 'Hadi',
            'Indra', 'Reynald', 'Kurnia', 'Lukman', 'Made', 'Nur', 'Oka', 'Faiq', 'Rizki', 'Slamet',
            'Teguh', 'Umar', 'Wahyu', 'Yudi', 'Zulkifli', 'Arif', 'Bambang', 'Candra', 'Dwi', 'Eri',
        ];

        $lastNames = [
            'Santoso', 'Wijaya', 'Kurniawan', 'Sari', 'Pratama', 'Utama', 'Putra', 'Wibowo', 'Setiawan', 'Hidayat',
            'Rahman', 'Hakim', 'Susanto', 'Gunawan', 'Permana', 'Nugroho', 'Saputra', 'Handoko', 'Firmansyah', 'Suryadi',
            'Purnomo', 'Widodo', 'Mahendra', 'Sugiarto', 'Pranoto', 'Wardana', 'Kusuma', 'Ananda', 'Surya', 'Adiputra',
        ];

        return $this->faker->randomElement($firstNames).' '.$this->faker->randomElement($lastNames);
    }

    /**
     * Generate realistic Indonesian female names
     */
    private function generateIndonesianFemaleName(): string
    {
        $firstNames = [
            'Siti', 'Sri', 'Dewi', 'Rina', 'Maya', 'Indah', 'Lestari', 'Fitri', 'Ayu', 'Ratna',
            'Wulan', 'Sari', 'Diah', 'Eka', 'Novi', 'Yuni', 'Tri', 'Dwi', 'Lia', 'Nita',
            'Putri', 'Anggun', 'Bella', 'Citra', 'Diana', 'Elsa', 'Farah', 'Gita', 'Hana', 'Ira',
        ];

        $lastNames = [
            'Sari', 'Dewi', 'Wati', 'Ningrum', 'Utami', 'Lestari', 'Maharani', 'Puspita', 'Rahayu', 'Safitri',
            'Handayani', 'Kusumawati', 'Pertiwi', 'Anggraini', 'Sulistyowati', 'Widyawati', 'Purnamasari', 'Novitasari',
            'Fitriani', 'Suryani', 'Kartika', 'Permatasari', 'Cahyani', 'Nurjanah', 'Wulandari', 'Andriani', 'Susanti', 'Ratnasari',
        ];

        return $this->faker->randomElement($firstNames).' '.$this->faker->randomElement($lastNames);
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

        $areas = [
            'Jakarta Pusat', 'Jakarta Selatan', 'Jakarta Timur', 'Jakarta Barat', 'Jakarta Utara',
            'Bogor', 'Depok', 'Tangerang', 'Bekasi', 'Bandung', 'Surabaya', 'Yogyakarta', 'Semarang',
        ];

        $street = $this->faker->randomElement($streets);
        $number = $this->faker->numberBetween(1, 999);
        $rt = $this->faker->numberBetween(1, 15);
        $rw = $this->faker->numberBetween(1, 10);
        $area = $this->faker->randomElement($areas);

        return "{$street} No. {$number}, RT {$rt}/RW {$rw}, {$area}";
    }

    /**
     * Generate realistic Indonesian KTP number (16 digits)
     * Format: PPDDMMYYGGGGSSSS
     * PP = Provinsi, DD = Kabupaten/Kota, MM = Kecamatan, YY = Tahun lahir, GGGG = Tanggal lahir + gender, SSSS = Serial
     */
    private function generateIndonesianKTP($birthDate, $gender): string
    {
        // Kode provinsi (contoh: 31 = DKI Jakarta, 32 = Jawa Barat, 33 = Jawa Tengah, 35 = Jawa Timur)
        $provinsi = $this->faker->randomElement(['31', '32', '33', '35', '36', '61', '73']);

        // Kode kabupaten/kota
        $kabupaten = $this->faker->numberBetween(10, 99);

        // Kode kecamatan
        $kecamatan = $this->faker->numberBetween(10, 99);

        // Tanggal lahir dengan kode gender (perempuan +40 pada tanggal)
        $day = (int) $birthDate->format('d');
        if ($gender === 'P') {
            $day += 40;
        }
        $dayFormatted = str_pad($day, 2, '0', STR_PAD_LEFT);

        $month = $birthDate->format('m');
        $year = $birthDate->format('y');

        // Serial number
        $serial = $this->faker->unique()->numberBetween(1000, 9999);

        return $provinsi.$kabupaten.$kecamatan.$dayFormatted.$month.$year.$serial;
    }

    /**
     * Indicate that the member is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'isactive' => 'N',
        ]);
    }

    /**
     * Indicate that the member is male.
     */
    public function male(): static
    {
        return $this->state(fn (array $attributes) => [
            'jenis_kelamin' => 'L', // L = Laki-laki sesuai enum
            'nama_lengkap' => $this->faker->name('male'),
        ]);
    }

    /**
     * Indicate that the member is female.
     */
    public function female(): static
    {
        return $this->state(fn (array $attributes) => [
            'jenis_kelamin' => 'P', // P = Perempuan sesuai enum
            'nama_lengkap' => $this->faker->name('female'),
        ]);
    }

    /**
     * Create member with existing user.
     */
    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $user->id,
            'nama_lengkap' => $user->firstname.' '.$user->lastname,
        ]);
    }
}
