<?php

use App\Models\Announcement;
use App\Models\Document;
use App\Models\Villager;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Route untuk testing query monitoring
Route::get('/test-queries', function () {
    $results = [];

    // Query 1: Cari warga berdasarkan NIK
    $startTime = microtime(true);
    $villager = Villager::where('nik', '3201234567890123')->first();
    $results['find_by_nik'] = [
        'query' => "Villager::where('nik', '...')->first()",
        'time' => round((microtime(true) - $startTime) * 1000, 2).' ms',
        'result' => $villager ? 'Found' : 'Not found',
    ];

    // Query 2: Cari warga berdasarkan nama (LIKE)
    $startTime = microtime(true);
    $villagers = Villager::where('name', 'like', '%Ahmad%')->get();
    $results['search_by_name'] = [
        'query' => "Villager::where('name', 'like', '%Ahmad%')->get()",
        'time' => round((microtime(true) - $startTime) * 1000, 2).' ms',
        'result' => $villagers->count().' records found',
    ];

    // Query 3: Filter dokumen berdasarkan status
    $startTime = microtime(true);
    $pendingCount = Document::where('status', 'pending')->count();
    $results['count_pending_documents'] = [
        'query' => "Document::where('status', 'pending')->count()",
        'time' => round((microtime(true) - $startTime) * 1000, 2).' ms',
        'result' => $pendingCount.' pending documents',
    ];

    // Query 4: Query dengan multiple kondisi (composite index)
    $startTime = microtime(true);
    $filtered = Villager::where('gender', 'male')
        ->where('marital_status', 'Kawin')
        ->get();
    $results['composite_filter'] = [
        'query' => "Villager::where('gender', 'male')->where('marital_status', 'Kawin')->get()",
        'time' => round((microtime(true) - $startTime) * 1000, 2).' ms',
        'result' => $filtered->count().' records found',
    ];

    // Query 5: Query dengan JOIN (eager loading)
    $startTime = microtime(true);
    $documents = Document::with(['villager', 'documentType'])
        ->where('status', 'completed')
        ->limit(100)
        ->get();
    $results['eager_loading'] = [
        'query' => "Document::with(['villager', 'documentType'])->where('status', 'completed')->limit(100)->get()",
        'time' => round((microtime(true) - $startTime) * 1000, 2).' ms',
        'result' => $documents->count().' documents with relations',
    ];

    // Query 6: Pengumuman yang dipublikasikan
    $startTime = microtime(true);
    $announcements = Announcement::where('is_published', true)
        ->whereNotNull('published_at')
        ->where('published_at', '<=', now())
        ->orderBy('published_at', 'desc')
        ->get();
    $results['published_announcements'] = [
        'query' => "Announcement::published()->orderBy('published_at', 'desc')->get()",
        'time' => round((microtime(true) - $startTime) * 1000, 2).' ms',
        'result' => $announcements->count().' published announcements',
    ];

    return response()->json([
        'message' => 'Query test completed. Check Telescope for detailed query information.',
        'results' => $results,
        'telescope_url' => url('/telescope/queries'),
    ], 200, [], JSON_PRETTY_PRINT);
});
