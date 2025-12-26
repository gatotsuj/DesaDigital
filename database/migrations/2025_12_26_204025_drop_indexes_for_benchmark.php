<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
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
            // JANGAN hapus idx_documents_villager_doctype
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

    public function down(): void
    {
        // Kembalikan index ke tabel villagers
        Schema::table('villagers', function (Blueprint $table) {
            $table->index('name', 'idx_villagers_name');
            $table->index('birth_date', 'idx_villagers_birth_date');
            $table->index(['gender', 'marital_status'], 'idx_villagers_gender_marital');
            $table->index('occupation', 'idx_villagers_occupation');
        });

        // Kembalikan index ke tabel documents
        Schema::table('documents', function (Blueprint $table) {
            $table->index('status', 'idx_documents_status');
            $table->index(['villager_id', 'document_type_id'], 'idx_documents_villager_doctype');
            $table->index('created_at', 'idx_documents_created_at');
            $table->index(['status', 'created_at'], 'idx_documents_status_created');
        });

        // Kembalikan index ke tabel announcements
        Schema::table('announcements', function (Blueprint $table) {
            $table->index(['is_published', 'published_at'], 'idx_announcements_published');
            $table->index('category', 'idx_announcements_category');
        });

        // Kembalikan index ke tabel families
        Schema::table('families', function (Blueprint $table) {
            $table->index('head_of_family', 'idx_families_head');
            $table->index(['rt', 'rw'], 'idx_families_rt_rw');
        });
    }
};
