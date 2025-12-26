<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('villagers', function (Blueprint $table) {
            // Index pada kolom name untuk fitur pencarian warga
            // Query: SELECT * FROM villagers WHERE name LIKE '%Ahmad%'
            // Tanpa index, MySQL harus scan seluruh tabel untuk mencari nama
            $table->index('name', 'idx_villagers_name');

            // Index pada kolom birth_date untuk filter dan sorting berdasarkan tanggal lahir
            // Query: SELECT * FROM villagers WHERE birth_date BETWEEN '1990-01-01' AND '2000-12-31'
            // Query: SELECT * FROM villagers ORDER BY birth_date DESC
            $table->index('birth_date', 'idx_villagers_birth_date');

            // Composite index pada gender dan marital_status
            // Query: SELECT * FROM villagers WHERE gender = 'male' AND marital_status = 'married'
            // Composite index efektif karena kedua kolom ini sering difilter bersamaan
            // untuk keperluan statistik dan laporan demografi
            $table->index(['gender', 'marital_status'], 'idx_villagers_gender_marital');

            // Index pada occupation untuk statistik pekerjaan warga
            // Query: SELECT occupation, COUNT(*) FROM villagers GROUP BY occupation
            $table->index('occupation', 'idx_villagers_occupation');
        });

        // Index untuk tabel documents
        Schema::table('documents', function (Blueprint $table) {
            // Index pada kolom status sangat penting karena query filter status
            // akan sangat sering digunakan oleh petugas desa
            // Query: SELECT * FROM documents WHERE status = 'pending'
            // Query: SELECT COUNT(*) FROM documents WHERE status = 'processing'
            $table->index('status', 'idx_documents_status');

            // Composite index pada villager_id dan document_type_id
            // Query: SELECT * FROM documents WHERE villager_id = 1 AND document_type_id = 2
            // Berguna untuk melihat riwayat pengajuan surat tertentu dari seorang warga
            $table->index(['villager_id', 'document_type_id'], 'idx_documents_villager_doctype');

            // Index pada created_at untuk sorting dan filter berdasarkan waktu pengajuan
            // Query: SELECT * FROM documents WHERE created_at >= '2024-01-01' ORDER BY created_at DESC
            $table->index('created_at', 'idx_documents_created_at');

            // Composite index pada status dan created_at untuk query yang sangat umum
            // Query: SELECT * FROM documents WHERE status = 'pending' ORDER BY created_at ASC
            // Ini membantu menampilkan antrian dokumen yang perlu diproses
            $table->index(['status', 'created_at'], 'idx_documents_status_created');
        });

        // Index untuk tabel announcements
        Schema::table('announcements', function (Blueprint $table) {
            // Composite index pada is_published dan published_at
            // Query: SELECT * FROM announcements WHERE is_published = 1 AND published_at <= NOW()
            // Ini adalah query paling umum untuk menampilkan pengumuman yang sudah dipublikasikan
            $table->index(['is_published', 'published_at'], 'idx_announcements_published');

            // Index pada category untuk filter pengumuman berdasarkan kategori
            // Query: SELECT * FROM announcements WHERE category = 'kesehatan'
            $table->index('category', 'idx_announcements_category');
        });

        // Index untuk tabel families
        Schema::table('families', function (Blueprint $table) {
            // Index pada head_of_family untuk pencarian berdasarkan nama kepala keluarga
            // Query: SELECT * FROM families WHERE head_of_family LIKE '%Budi%'
            $table->index('head_of_family', 'idx_families_head');

            // Composite index pada rt dan rw untuk filter berdasarkan wilayah
            // Query: SELECT * FROM families WHERE rt = '001' AND rw = '005'
            // Berguna untuk menampilkan data keluarga per wilayah RT/RW
            $table->index(['rt', 'rw'], 'idx_families_rt_rw');
        });
    }

    public function down(): void
    {
        // Hapus index dari tabel villagers
        Schema::table('villagers', function (Blueprint $table) {
            $table->dropIndex('idx_villagers_name');
            $table->dropIndex('idx_villagers_birth_date');
            $table->dropIndex('idx_villagers_gender_marital');
            $table->dropIndex('idx_villagers_occupation');
        });

        // Hapus index dari tabel documents
        Schema::table('documents', function (Blueprint $table) {
            $table->dropIndex('idx_documents_status');
            $table->dropIndex('idx_documents_villager_doctype');
            $table->dropIndex('idx_documents_created_at');
            $table->dropIndex('idx_documents_status_created');
        });

        // Hapus index dari tabel announcements
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropIndex('idx_announcements_published');
            $table->dropIndex('idx_announcements_category');
        });

        // Hapus index dari tabel families
        Schema::table('families', function (Blueprint $table) {
            $table->dropIndex('idx_families_head');
            $table->dropIndex('idx_families_rt_rw');
        });
    }
};
