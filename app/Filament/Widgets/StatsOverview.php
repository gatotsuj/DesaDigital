<?php

namespace App\Filament\Widgets;

use App\Models\Announcement;
use App\Models\Document;
use App\Models\Family;
use App\Models\Villager;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected static ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        // Semua query di bawah ini memanfaatkan index yang sudah dibuat

        // Total warga - menggunakan primary index
        $totalVillagers = Villager::count();

        // Total keluarga - menggunakan primary index
        $totalFamilies = Family::count();

        // Dokumen pending - menggunakan index idx_documents_status
        $pendingDocuments = Document::where('status', 'pending')->count();

        // Dokumen selesai bulan ini - menggunakan composite index idx_documents_status_created
        $completedThisMonth = Document::where('status', 'completed')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        // Pengumuman aktif - menggunakan composite index idx_announcements_published
        $activeAnnouncements = Announcement::where('is_published', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->count();

        // Statistik warga berdasarkan gender - menggunakan composite index idx_villagers_gender_marital
        $maleCount = Villager::where('gender', 'male')->count();
        $femaleCount = Villager::where('gender', 'female')->count();

        // Rata-rata anggota per keluarga
        $avgMembersPerFamily = $totalFamilies > 0
            ? round($totalVillagers / $totalFamilies, 1)
            : 0;

        return [
            Stat::make('Total Warga', number_format($totalVillagers))
                ->description("L: {$maleCount} | P: {$femaleCount}")
                ->descriptionIcon('heroicon-o-users')
                ->color('primary')
                ->chart([7, 3, 4, 5, 6, 3, 5, 8]),

            Stat::make('Total Keluarga', number_format($totalFamilies))
                ->description("Rata-rata {$avgMembersPerFamily} anggota/KK")
                ->descriptionIcon('heroicon-o-home')
                ->color('success')
                ->chart([7, 3, 4, 5, 6, 3, 5, 8]),

            Stat::make('Dokumen Pending', number_format($pendingDocuments))
                ->description('Menunggu diproses')
                ->descriptionIcon('heroicon-o-clock')
                ->color($pendingDocuments > 50 ? 'danger' : 'warning')
                ->chart([7, 3, 4, 5, 6, 3, 5, 8]),

            Stat::make('Selesai Bulan Ini', number_format($completedThisMonth))
                ->description('Dokumen selesai')
                ->descriptionIcon('heroicon-o-check-circle')
                ->color('success')
                ->chart([7, 3, 4, 5, 6, 3, 5, 8]),

            Stat::make('Pengumuman Aktif', number_format($activeAnnouncements))
                ->description('Sedang dipublikasi')
                ->descriptionIcon('heroicon-o-megaphone')
                ->color('info')
                ->chart([7, 3, 4, 5, 6, 3, 5, 8]),
        ];
    }
}
