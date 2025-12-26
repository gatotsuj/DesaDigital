<?php

namespace Database\Factories;

use App\Models\DocumentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DocumentType>
 */
class DocumentTypeFactory extends Factory
{
    protected $model = DocumentType::class;

    /**
     * Daftar jenis surat yang umum di desa
     */
    private array $documentTypes = [
        [
            'name' => 'Surat Keterangan Domisili',
            'code' => 'SKD',
            'description' => 'Surat keterangan yang menyatakan seseorang berdomisili di wilayah desa',
            'requirements' => ['KTP', 'Kartu Keluarga', 'Pas Foto 3x4'],
        ],
        [
            'name' => 'Surat Keterangan Tidak Mampu',
            'code' => 'SKTM',
            'description' => 'Surat keterangan untuk warga yang kurang mampu secara ekonomi',
            'requirements' => ['KTP', 'Kartu Keluarga', 'Surat Pengantar RT/RW'],
        ],
        [
            'name' => 'Surat Pengantar KTP',
            'code' => 'SP-KTP',
            'description' => 'Surat pengantar untuk pembuatan atau perpanjangan KTP',
            'requirements' => ['Kartu Keluarga', 'Pas Foto 3x4', 'KTP Lama (jika perpanjangan)'],
        ],
        [
            'name' => 'Surat Keterangan Usaha',
            'code' => 'SKU',
            'description' => 'Surat keterangan untuk keperluan usaha atau bisnis',
            'requirements' => ['KTP', 'Kartu Keluarga', 'Bukti Usaha'],
        ],
        [
            'name' => 'Surat Keterangan Kelahiran',
            'code' => 'SKL',
            'description' => 'Surat keterangan untuk pencatatan kelahiran',
            'requirements' => ['KTP Orang Tua', 'Kartu Keluarga', 'Surat Keterangan dari Bidan/RS'],
        ],
        [
            'name' => 'Surat Keterangan Kematian',
            'code' => 'SKM',
            'description' => 'Surat keterangan untuk pencatatan kematian',
            'requirements' => ['KTP Almarhum', 'Kartu Keluarga', 'Surat Keterangan dari RS/Dokter'],
        ],
        [
            'name' => 'Surat Pengantar Nikah',
            'code' => 'SPN',
            'description' => 'Surat pengantar untuk keperluan pernikahan',
            'requirements' => ['KTP', 'Kartu Keluarga', 'Akta Kelahiran', 'Pas Foto'],
        ],
        [
            'name' => 'Surat Keterangan Pindah',
            'code' => 'SKP',
            'description' => 'Surat keterangan untuk warga yang akan pindah domisili',
            'requirements' => ['KTP', 'Kartu Keluarga', 'Surat Pengantar RT/RW'],
        ],
        [
            'name' => 'Surat Keterangan Catatan Kepolisian',
            'code' => 'SKCK',
            'description' => 'Surat pengantar untuk pembuatan SKCK',
            'requirements' => ['KTP', 'Kartu Keluarga', 'Pas Foto 4x6'],
        ],
        [
            'name' => 'Surat Keterangan Izin Keramaian',
            'code' => 'SKIK',
            'description' => 'Surat izin untuk mengadakan acara atau keramaian',
            'requirements' => ['KTP', 'Surat Permohonan', 'Denah Lokasi'],
        ],
    ];

    private static int $typeIndex = 0;

    public function definition(): array
    {
        // Gunakan data dari daftar jika masih ada
        if (self::$typeIndex < count($this->documentTypes)) {
            $type = $this->documentTypes[self::$typeIndex];
            self::$typeIndex++;

            return [
                'name' => $type['name'],
                'code' => $type['code'],
                'description' => $type['description'],
                'requirements' => $type['requirements'],
                'is_active' => true,
            ];
        }

        // Jika sudah habis, generate random
        return [
            'name' => 'Surat '.$this->faker->words(3, true),
            'code' => strtoupper($this->faker->lexify('S??')),
            'description' => $this->faker->sentence(),
            'requirements' => ['KTP', 'Kartu Keluarga'],
            'is_active' => $this->faker->boolean(90),
        ];
    }
}
