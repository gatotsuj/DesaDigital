<?php

namespace App\Console\Commands;

use App\Models\Announcement;
use App\Models\Document;
use App\Models\Family;
use App\Models\Villager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BenchmarkQueries extends Command
{
    protected $signature = 'benchmark:queries {--iterations=10 : Number of iterations for each query}';

    protected $description = 'Benchmark database queries to measure index performance';

    private array $results = [];

    public function handle(): int
    {
        $iterations = (int) $this->option('iterations');

        $this->info('');
        $this->info('╔════════════════════════════════════════════════════════════╗');
        $this->info('║         DATABASE QUERY BENCHMARK - DESA DIGITAL            ║');
        $this->info('╠════════════════════════════════════════════════════════════╣');
        $this->info("║  Iterations per query: {$iterations}                                   ║");
        $this->info('║  Total villagers: '.str_pad(number_format(Villager::count()), 8).'                             ║');
        $this->info('║  Total documents: '.str_pad(number_format(Document::count()), 8).'                             ║');
        $this->info('╚════════════════════════════════════════════════════════════╝');
        $this->info('');

        // Ambil sample data untuk testing
        $sampleNik = Villager::inRandomOrder()->first()?->nik ?? '3201234567890123';
        $sampleFamilyCard = Family::inRandomOrder()->first()?->family_card_number ?? '3201234567890123';

        $this->info("Sample NIK: {$sampleNik}");
        $this->info("Sample Family Card: {$sampleFamilyCard}");
        $this->info('');

        // Jalankan benchmark untuk setiap skenario
        $this->runBenchmark(
            'Pencarian Warga berdasarkan NIK (Unique Index)',
            fn () => Villager::where('nik', $sampleNik)->first(),
            $iterations
        );

        $this->runBenchmark(
            'Pencarian Warga berdasarkan Nama (LIKE query)',
            fn () => Villager::where('name', 'like', '%Ahmad%')->get(),
            $iterations
        );

        $this->runBenchmark(
            'Pencarian Keluarga berdasarkan Nomor KK',
            fn () => Family::where('family_card_number', $sampleFamilyCard)->first(),
            $iterations
        );

        $this->runBenchmark(
            'Filter Dokumen berdasarkan Status (pending)',
            fn () => Document::where('status', 'pending')->count(),
            $iterations
        );

        $this->runBenchmark(
            'Filter Dokumen berdasarkan Status (completed)',
            fn () => Document::where('status', 'completed')->get(),
            $iterations
        );

        $this->runBenchmark(
            'Filter Warga: Gender + Marital Status (Composite)',
            fn () => Villager::where('gender', 'male')->where('marital_status', 'Kawin')->get(),
            $iterations
        );

        $this->runBenchmark(
            'Filter Warga: Hanya Marital Status',
            fn () => Villager::where('marital_status', 'Belum Kawin')->get(),
            $iterations
        );

        $this->runBenchmark(
            'Filter Keluarga berdasarkan RT dan RW (Composite)',
            fn () => Family::where('rt', '001')->where('rw', '001')->get(),
            $iterations
        );

        $this->runBenchmark(
            'Dokumen dengan Eager Loading (villager + documentType)',
            fn () => Document::with(['villager', 'documentType'])->where('status', 'pending')->limit(100)->get(),
            $iterations
        );

        $this->runBenchmark(
            'Pengumuman Published dengan Order By',
            fn () => Announcement::where('is_published', true)->whereNotNull('published_at')->orderBy('published_at', 'desc')->get(),
            $iterations
        );

        $this->runBenchmark(
            'Count Warga berdasarkan Pekerjaan (GROUP BY)',
            fn () => Villager::select('occupation', DB::raw('count(*) as total'))->groupBy('occupation')->get(),
            $iterations
        );

        $this->runBenchmark(
            'Warga dengan Sorting berdasarkan Tanggal Lahir',
            fn () => Villager::orderBy('birth_date', 'desc')->limit(100)->get(),
            $iterations
        );

        // Tampilkan hasil dalam tabel
        $this->displayResults();

        // Jalankan EXPLAIN analysis
        $this->info('');
        $this->analyzeWithExplain($sampleNik, $sampleFamilyCard);

        return Command::SUCCESS;
    }

    private function runBenchmark(string $name, callable $query, int $iterations): void
    {
        $this->info("Running: {$name}");
        $bar = $this->output->createProgressBar($iterations);
        $bar->start();

        $times = [];

        // Warm up query (tidak dihitung)
        $query();

        for ($i = 0; $i < $iterations; $i++) {
            // Clear query cache untuk hasil yang akurat
            DB::connection()->flushQueryLog();

            $startTime = microtime(true);
            $result = $query();
            $endTime = microtime(true);

            $times[] = ($endTime - $startTime) * 1000; // Convert to milliseconds
            $bar->advance();
        }

        $bar->finish();
        $this->info('');

        // Hitung statistik
        $avgTime = array_sum($times) / count($times);
        $minTime = min($times);
        $maxTime = max($times);

        $this->results[] = [
            'name' => $name,
            'avg' => round($avgTime, 2),
            'min' => round($minTime, 2),
            'max' => round($maxTime, 2),
        ];
    }

    private function displayResults(): void
    {
        $this->info('');
        $this->info('╔══════════════════════════════════════════════════════════════════════════════╗');
        $this->info('║                           BENCHMARK RESULTS                                  ║');
        $this->info('╠══════════════════════════════════════════════════════════════════════════════╣');

        $this->table(
            ['Query', 'Avg (ms)', 'Min (ms)', 'Max (ms)', 'Status'],
            collect($this->results)->map(function ($result) {
                $status = $result['avg'] < 10 ? '✓ Excellent' :
                         ($result['avg'] < 50 ? '● Good' :
                         ($result['avg'] < 100 ? '◐ Moderate' : '✗ Slow'));

                return [
                    substr($result['name'], 0, 45).(strlen($result['name']) > 45 ? '...' : ''),
                    $result['avg'],
                    $result['min'],
                    $result['max'],
                    $status,
                ];
            })->toArray()
        );

        $this->info('');
        $this->info('Legend: ✓ Excellent (<10ms) | ● Good (<50ms) | ◐ Moderate (<100ms) | ✗ Slow (≥100ms)');
    }

    private function analyzeWithExplain(string $sampleNik, string $sampleFamilyCard): void
    {
        $this->info('');
        $this->info('╔══════════════════════════════════════════════════════════════════════════════╗');
        $this->info('║                         EXPLAIN ANALYSIS                                     ║');
        $this->info('╚══════════════════════════════════════════════════════════════════════════════╝');
        $this->info('');

        $queries = [
            [
                'name' => 'Pencarian NIK (Unique Index)',
                'sql' => "EXPLAIN SELECT * FROM villagers WHERE nik = '{$sampleNik}'",
            ],
            [
                'name' => 'Pencarian Nama (Regular Index)',
                'sql' => "EXPLAIN SELECT * FROM villagers WHERE name LIKE '%Ahmad%'",
            ],
            [
                'name' => 'Filter Status Dokumen',
                'sql' => "EXPLAIN SELECT * FROM documents WHERE status = 'pending'",
            ],
            [
                'name' => 'Composite Index (gender + marital_status)',
                'sql' => "EXPLAIN SELECT * FROM villagers WHERE gender = 'male' AND marital_status = 'Kawin'",
            ],
            [
                'name' => 'Hanya Marital Status (tanpa gender)',
                'sql' => "EXPLAIN SELECT * FROM villagers WHERE marital_status = 'Belum Kawin'",
            ],
            [
                'name' => 'Composite Index RT + RW',
                'sql' => "EXPLAIN SELECT * FROM families WHERE rt = '001' AND rw = '001'",
            ],
        ];

        foreach ($queries as $query) {
            $this->info("► {$query['name']}");
            $this->info('  SQL: '.str_replace('EXPLAIN ', '', $query['sql']));

            $result = DB::select($query['sql']);

            if (! empty($result)) {
                $explain = $result[0];

                $type = $explain->type ?? 'N/A';
                $possibleKeys = $explain->possible_keys ?? 'NULL';
                $key = $explain->key ?? 'NULL';
                $rows = $explain->rows ?? 'N/A';
                $extra = $explain->Extra ?? '';

                // Interpretasi type
                $typeInterpretation = match ($type) {
                    'const', 'eq_ref' => '(Excellent - Direct lookup)',
                    'ref' => '(Good - Index lookup)',
                    'range' => '(Good - Index range scan)',
                    'index' => '(Moderate - Full index scan)',
                    'ALL' => '(Poor - Full table scan!)',
                    default => ''
                };

                $this->info('  ┌─────────────────────────────────────────────────────');
                $this->info("  │ Type         : {$type} {$typeInterpretation}");
                $this->info("  │ Possible Keys: {$possibleKeys}");
                $this->info("  │ Key Used     : {$key}");
                $this->info("  │ Rows Examined: {$rows}");
                if ($extra) {
                    $this->info("  │ Extra        : {$extra}");
                }
                $this->info('  └─────────────────────────────────────────────────────');
            }

            $this->info('');
        }

        $this->info('');
        $this->info('EXPLAIN Type Reference (Best to Worst):');
        $this->info('  1. system/const : Single row lookup (primary/unique key)');
        $this->info('  2. eq_ref       : One row per combination (JOIN with unique key)');
        $this->info('  3. ref          : Multiple rows via index lookup');
        $this->info('  4. range        : Index range scan (BETWEEN, <, >, IN)');
        $this->info('  5. index        : Full index scan (better than ALL)');
        $this->info('  6. ALL          : Full table scan (worst - no index used!)');
    }
}
