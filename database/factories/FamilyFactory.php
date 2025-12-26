<?php

namespace Database\Factories;

use App\Models\Family;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Family>
 */
class FamilyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    protected $model = Family::class;

    /**
     * Daftar kota di Indonesia untuk variasi data
     */
    private array $cities = [
        'Jakarta', 'Surabaya', 'Bandung', 'Medan', 'Semarang',
        'Makassar', 'Palembang', 'Tangerang', 'Depok', 'Bekasi',
        'Bogor', 'Malang', 'Yogyakarta', 'Solo', 'Denpasar',
        'Banjarmasin', 'Pontianak', 'Samarinda', 'Padang', 'Pekanbaru',
    ];

    /**
     * Daftar nama jalan umum di Indonesia
     */
    private array $streets = [
        'Jl. Merdeka', 'Jl. Sudirman', 'Jl. Gatot Subroto', 'Jl. Ahmad Yani',
        'Jl. Diponegoro', 'Jl. Imam Bonjol', 'Jl. Kartini', 'Jl. Pahlawan',
        'Jl. Veteran', 'Jl. Pemuda', 'Jl. Asia Afrika', 'Jl. Thamrin',
        'Jl. Mangga', 'Jl. Melati', 'Jl. Mawar', 'Jl. Kenanga',
        'Jl. Flamboyan', 'Jl. Anggrek', 'Jl. Cempaka', 'Jl. Dahlia',
    ];

    public function definition(): array
    {
        // Generate nomor KK dengan format yang valid (16 digit)
        // Format: PPKKCC-DDMMYY-XXXX
        // PP = Kode Provinsi, KK = Kode Kabupaten, CC = Kode Kecamatan
        // DDMMYY = Tanggal pembuatan, XXXX = Nomor urut
        $provinceCode = str_pad($this->faker->numberBetween(11, 94), 2, '0', STR_PAD_LEFT);
        $regencyCode = str_pad($this->faker->numberBetween(1, 99), 2, '0', STR_PAD_LEFT);
        $districtCode = str_pad($this->faker->numberBetween(1, 99), 2, '0', STR_PAD_LEFT);
        $dateCode = $this->faker->date('dmy');
        $sequenceCode = str_pad($this->faker->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT);

        $familyCardNumber = $provinceCode.$regencyCode.$districtCode.$dateCode;
        // Pastikan total 16 digit
        $familyCardNumber = substr($familyCardNumber, 0, 12).$sequenceCode;

        // Generate alamat yang realistis
        $street = $this->faker->randomElement($this->streets);
        $houseNumber = $this->faker->numberBetween(1, 200);
        $city = $this->faker->randomElement($this->cities);
        $address = "{$street} No. {$houseNumber}, {$city}";

        return [
            'family_card_number' => $familyCardNumber,
            'head_of_family' => $this->faker->name(),
            'address' => $address,
            'rt' => str_pad($this->faker->numberBetween(1, 20), 3, '0', STR_PAD_LEFT),
            'rw' => str_pad($this->faker->numberBetween(1, 10), 3, '0', STR_PAD_LEFT),
            'postal_code' => $this->faker->postcode(),
        ];
    }
}
