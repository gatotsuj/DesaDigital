<?php

namespace Database\Factories;

use App\Models\Document;
use App\Models\DocumentType;
use App\Models\Villager;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Document>
 */
class DocumentFactory extends Factory
{
    protected $model = Document::class;

    /**
     * Daftar keperluan pengajuan surat
     */
    private array $purposes = [
        'Untuk keperluan melamar pekerjaan',
        'Untuk keperluan pendaftaran sekolah anak',
        'Untuk keperluan pengajuan kredit bank',
        'Untuk keperluan pembuatan paspor',
        'Untuk keperluan pendaftaran BPJS',
        'Untuk keperluan klaim asuransi',
        'Untuk keperluan pendaftaran kuliah',
        'Untuk keperluan administrasi kantor',
        'Untuk keperluan pengajuan bantuan sosial',
        'Untuk keperluan pembuatan SIM',
        'Untuk keperluan pendaftaran CPNS',
        'Untuk keperluan pengajuan KPR',
        'Untuk keperluan beasiswa',
        'Untuk keperluan visa',
        'Untuk keperluan administrasi pernikahan',
    ];

    /**
     * Daftar catatan dari petugas
     */
    private array $notes = [
        'Dokumen sudah lengkap',
        'Menunggu verifikasi data',
        'Perlu tambahan dokumen pendukung',
        'Sedang dalam proses tanda tangan kepala desa',
        'Data sudah diverifikasi',
        'Mohon melengkapi fotokopi KK',
        'Proses selesai, silakan diambil',
        'Ditolak karena data tidak valid',
        'Menunggu jadwal pelayanan',
        null,
    ];

    public function definition(): array
    {
        $status = $this->faker->randomElement(['pending', 'processing', 'completed', 'rejected']);

        // Tentukan completed_at berdasarkan status
        $completedAt = null;
        if ($status === 'completed') {
            $completedAt = $this->faker->dateTimeBetween('-30 days', 'now');
        }

        // Generate nomor surat jika sudah selesai
        $documentNumber = null;
        if ($status === 'completed') {
            $documentNumber = sprintf(
                '%s/%03d/%s/%s',
                $this->faker->randomElement(['SKD', 'SKTM', 'SKU', 'SKL']),
                $this->faker->numberBetween(1, 999),
                $this->faker->randomElement(['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII']),
                date('Y')
            );
        }

        return [
            'villager_id' => Villager::factory(),
            'document_type_id' => DocumentType::factory(),
            'document_number' => $documentNumber,
            'purpose' => $this->faker->randomElement($this->purposes),
            'status' => $status,
            'notes' => $this->faker->randomElement($this->notes),
            'completed_at' => $completedAt,
            'created_at' => $this->faker->dateTimeBetween('-90 days', 'now'),
        ];
    }

    /**
     * State untuk dokumen pending
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
            'document_number' => null,
            'completed_at' => null,
            'notes' => 'Menunggu verifikasi data',
        ]);
    }

    /**
     * State untuk dokumen completed
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'completed_at' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'notes' => 'Dokumen sudah selesai diproses',
        ]);
    }
}
