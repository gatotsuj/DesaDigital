<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\Family;
use App\Models\Villager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Disable foreign key checks untuk mempercepat seeding
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        // Truncate semua tabel
        Document::truncate();
        Villager::truncate();
        Family::truncate();
        DocumentType::truncate();
        Announcement::truncate();

        // Enable kembali foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $this->command->info('Memulai proses seeding...');
        $this->command->newLine();

        // Buat jenis dokumen terlebih dahulu (10 jenis)
        $this->command->info('Membuat 10 jenis dokumen...');
        $documentTypes = DocumentType::factory(10)->create();
        $this->command->info('✓ Jenis dokumen berhasil dibuat');
        $this->command->newLine();

        // Buat keluarga dan warga
        $this->command->info('Membuat 1.000 keluarga dan 5.000 warga...');
        $bar = $this->command->getOutput()->createProgressBar(1000);
        $bar->start();

        // Kita akan membuat 1000 keluarga dengan rata-rata 5 warga per keluarga
        $families = collect();
        $villagersData = collect();

        for ($i = 0; $i < 1000; $i++) {
            // Buat keluarga
            $family = Family::factory()->create();
            $families->push($family);

            // Buat kepala keluarga
            Villager::factory()
                ->asHeadOfFamily()
                ->create(['family_id' => $family->id]);

            // Buat anggota keluarga lainnya (3-6 orang)
            $memberCount = rand(3, 6);
            Villager::factory($memberCount)
                ->create(['family_id' => $family->id]);

            $bar->advance();
        }

        $bar->finish();
        $this->command->newLine(2);
        $this->command->info('✓ Keluarga dan warga berhasil dibuat');
        $this->command->info('  Total keluarga: '.Family::count());
        $this->command->info('  Total warga: '.Villager::count());
        $this->command->newLine();

        // Ambil semua villager IDs untuk digunakan saat membuat dokumen
        $villagerIds = Villager::pluck('id')->toArray();
        $documentTypeIds = $documentTypes->pluck('id')->toArray();

        // Buat dokumen dalam batch untuk efisiensi
        $this->command->info('Membuat 10.000 dokumen...');
        $bar = $this->command->getOutput()->createProgressBar(100);
        $bar->start();

        // Buat 10.000 dokumen dalam 100 batch (100 dokumen per batch)
        for ($batch = 0; $batch < 100; $batch++) {
            $documents = [];

            for ($i = 0; $i < 100; $i++) {
                $status = ['pending', 'processing', 'completed', 'rejected'][rand(0, 3)];
                $createdAt = now()->subDays(rand(1, 90));

                $documents[] = [
                    'villager_id' => $villagerIds[array_rand($villagerIds)],
                    'document_type_id' => $documentTypeIds[array_rand($documentTypeIds)],
                    'document_number' => $status === 'completed' ? 'DOC/'.str_pad($batch * 100 + $i + 1, 6, '0', STR_PAD_LEFT).'/'.date('Y') : null,
                    'purpose' => $this->getRandomPurpose(),
                    'status' => $status,
                    'notes' => rand(0, 1) ? 'Catatan untuk dokumen ini' : null,
                    'completed_at' => $status === 'completed' ? $createdAt->addDays(rand(1, 7)) : null,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ];
            }

            // Bulk insert untuk efisiensi
            Document::insert($documents);
            $bar->advance();
        }

        $bar->finish();
        $this->command->newLine(2);
        $this->command->info('✓ Dokumen berhasil dibuat');
        $this->command->info('  Total dokumen: '.Document::count());
        $this->command->newLine();

        // Buat pengumuman
        $this->command->info('Membuat 100 pengumuman...');
        Announcement::factory(100)->create();
        $this->command->info('✓ Pengumuman berhasil dibuat');
        $this->command->info('  Total pengumuman: '.Announcement::count());
        $this->command->newLine();

        // Tampilkan ringkasan
        $this->command->newLine();
        $this->command->info('========================================');
        $this->command->info('SEEDING SELESAI!');
        $this->command->info('========================================');
        $this->command->info('Total Keluarga    : '.number_format(Family::count()));
        $this->command->info('Total Warga       : '.number_format(Villager::count()));
        $this->command->info('Total Jenis Surat : '.number_format(DocumentType::count()));
        $this->command->info('Total Dokumen     : '.number_format(Document::count()));
        $this->command->info('Total Pengumuman  : '.number_format(Announcement::count()));
        $this->command->info('========================================');
    }

    /**
     * Mendapatkan purpose random untuk dokumen
     */
    private function getRandomPurpose(): string
    {
        $purposes = [
            'Untuk keperluan melamar pekerjaan',
            'Untuk keperluan pendaftaran sekolah',
            'Untuk keperluan pengajuan kredit',
            'Untuk keperluan pembuatan paspor',
            'Untuk keperluan pendaftaran BPJS',
            'Untuk keperluan administrasi',
            'Untuk keperluan beasiswa',
            'Untuk keperluan visa',
        ];

        return $purposes[array_rand($purposes)];
    }
}
