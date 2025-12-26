<?php

namespace Database\Factories;

use App\Models\Family;
use App\Models\Villager;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Villager>
 */
class VillagerFactory extends Factory
{
    protected $model = Villager::class;

    /**
     * Daftar kota kelahiran di Indonesia
     */
    private array $birthPlaces = [
        'Jakarta', 'Surabaya', 'Bandung', 'Medan', 'Semarang',
        'Makassar', 'Palembang', 'Tangerang', 'Depok', 'Bekasi',
        'Bogor', 'Malang', 'Yogyakarta', 'Solo', 'Denpasar',
        'Banjarmasin', 'Pontianak', 'Samarinda', 'Padang', 'Pekanbaru',
        'Manado', 'Jayapura', 'Ambon', 'Kupang', 'Mataram',
        'Bengkulu', 'Jambi', 'Lampung', 'Palangkaraya', 'Kendari',
    ];

    /**
     * Daftar agama di Indonesia
     */
    private array $religions = [
        'Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu',
    ];

    /**
     * Daftar tingkat pendidikan
     */
    private array $educations = [
        'Tidak/Belum Sekolah', 'SD/Sederajat', 'SMP/Sederajat',
        'SMA/Sederajat', 'D1', 'D2', 'D3', 'D4/S1', 'S2', 'S3',
    ];

    /**
     * Daftar pekerjaan umum
     */
    private array $occupations = [
        'Petani', 'Pedagang', 'PNS', 'Karyawan Swasta', 'Wiraswasta',
        'Buruh', 'Nelayan', 'Guru', 'Dokter', 'Perawat',
        'TNI/Polri', 'Ibu Rumah Tangga', 'Pelajar/Mahasiswa', 'Tidak Bekerja',
        'Pensiunan', 'Sopir', 'Tukang', 'Montir', 'Pengacara', 'Akuntan',
    ];

    /**
     * Daftar status perkawinan
     */
    private array $maritalStatuses = [
        'Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati',
    ];

    /**
     * Daftar nama depan pria Indonesia
     */
    private array $maleFirstNames = [
        'Ahmad', 'Muhammad', 'Budi', 'Andi', 'Dedi', 'Eko', 'Agus',
        'Hendra', 'Irwan', 'Joko', 'Bambang', 'Cahyo', 'Dimas', 'Fajar',
        'Gilang', 'Hadi', 'Ivan', 'Johan', 'Kurniawan', 'Lukman',
        'Maulana', 'Nugroho', 'Oscar', 'Putra', 'Rizky', 'Surya', 'Teguh',
    ];

    /**
     * Daftar nama depan wanita Indonesia
     */
    private array $femaleFirstNames = [
        'Siti', 'Sri', 'Dewi', 'Ani', 'Rina', 'Yuni', 'Ratna',
        'Wati', 'Lestari', 'Indah', 'Putri', 'Nur', 'Fitri', 'Maya',
        'Nia', 'Dian', 'Eka', 'Wulan', 'Ayu', 'Mega', 'Citra',
        'Bunga', 'Kartika', 'Laras', 'Mentari', 'Nadia', 'Sari',
    ];

    /**
     * Daftar nama belakang Indonesia
     */
    private array $lastNames = [
        'Pratama', 'Saputra', 'Wijaya', 'Hidayat', 'Santoso', 'Susanto',
        'Setiawan', 'Permana', 'Kusuma', 'Nugraha', 'Ramadhan', 'Putra',
        'Wibowo', 'Siregar', 'Nasution', 'Lubis', 'Hutapea', 'Siahaan',
        'Panjaitan', 'Situmorang', 'Hasibuan', 'Harahap', 'Simbolon',
    ];

    public function definition(): array
    {
        // Tentukan gender terlebih dahulu untuk menentukan nama
        $gender = $this->faker->randomElement(['male', 'female']);

        // Generate nama berdasarkan gender
        if ($gender === 'male') {
            $firstName = $this->faker->randomElement($this->maleFirstNames);
        } else {
            $firstName = $this->faker->randomElement($this->femaleFirstNames);
        }
        $lastName = $this->faker->randomElement($this->lastNames);
        $fullName = "{$firstName} {$lastName}";

        // Generate NIK dengan format yang valid (16 digit)
        // Format: PPKKCC-DDMMYY-XXXX
        // Untuk wanita, tanggal ditambah 40
        $provinceCode = str_pad($this->faker->numberBetween(11, 94), 2, '0', STR_PAD_LEFT);
        $regencyCode = str_pad($this->faker->numberBetween(1, 99), 2, '0', STR_PAD_LEFT);
        $districtCode = str_pad($this->faker->numberBetween(1, 99), 2, '0', STR_PAD_LEFT);

        $birthDate = $this->faker->dateTimeBetween('-70 years', '-17 years');
        $day = (int) $birthDate->format('d');
        if ($gender === 'female') {
            $day += 40; // Konvensi NIK Indonesia untuk wanita
        }
        $dateCode = str_pad($day, 2, '0', STR_PAD_LEFT).$birthDate->format('my');
        $sequenceCode = str_pad($this->faker->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT);

        $nik = $provinceCode.$regencyCode.$districtCode.$dateCode.$sequenceCode;

        // Tentukan status perkawinan berdasarkan umur
        $age = (int) $birthDate->diff(now())->y;
        if ($age < 20) {
            $maritalStatus = 'Belum Kawin';
        } else {
            $maritalStatus = $this->faker->randomElement($this->maritalStatuses);
        }

        // Tentukan pendidikan berdasarkan umur
        if ($age < 7) {
            $education = 'Tidak/Belum Sekolah';
        } elseif ($age < 13) {
            $education = $this->faker->randomElement(['Tidak/Belum Sekolah', 'SD/Sederajat']);
        } elseif ($age < 16) {
            $education = $this->faker->randomElement(['SD/Sederajat', 'SMP/Sederajat']);
        } elseif ($age < 19) {
            $education = $this->faker->randomElement(['SMP/Sederajat', 'SMA/Sederajat']);
        } else {
            $education = $this->faker->randomElement($this->educations);
        }

        // Tentukan pekerjaan berdasarkan umur dan status
        if ($age < 17) {
            $occupation = 'Pelajar/Mahasiswa';
        } elseif ($age > 60) {
            $occupation = $this->faker->randomElement(['Pensiunan', 'Tidak Bekerja', 'Petani', 'Pedagang']);
        } else {
            $occupation = $this->faker->randomElement($this->occupations);
        }

        return [
            'family_id' => Family::factory(),
            'nik' => $nik,
            'name' => $fullName,
            'birth_place' => $this->faker->randomElement($this->birthPlaces),
            'birth_date' => $birthDate->format('Y-m-d'),
            'gender' => $gender,
            'religion' => $this->faker->randomElement($this->religions),
            'education' => $education,
            'occupation' => $occupation,
            'marital_status' => $maritalStatus,
            'blood_type' => $this->faker->optional(0.7)->randomElement(['A', 'B', 'AB', 'O']),
            'is_head_of_family' => false,
            'phone' => $this->faker->optional(0.6)->numerify('08##########'),
        ];
    }

    /**
     * State untuk kepala keluarga
     */
    public function asHeadOfFamily(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_head_of_family' => true,
            'gender' => 'male',
            'marital_status' => 'Kawin',
        ]);
    }
}
