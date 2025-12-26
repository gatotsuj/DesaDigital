<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExplainQuery extends Command
{
    protected $signature = 'explain:query {sql : The SQL query to explain}';

    protected $description = 'Run EXPLAIN on a SQL query and display detailed analysis';

    public function handle(): int
    {
        $sql = $this->argument('sql');

        // Pastikan query dimulai dengan SELECT
        if (! str_starts_with(strtoupper(trim($sql)), 'SELECT')) {
            $this->error('Only SELECT queries can be explained.');

            return Command::FAILURE;
        }

        $this->info('');
        $this->info('Analyzing query:');
        $this->info($sql);
        $this->info('');

        try {
            // Jalankan EXPLAIN
            $explainResult = DB::select("EXPLAIN {$sql}");

            // Jalankan EXPLAIN ANALYZE jika MySQL 8.0+
            $analyzeResult = null;
            try {
                $analyzeResult = DB::select("EXPLAIN ANALYZE {$sql}");
            } catch (\Exception $e) {
                // EXPLAIN ANALYZE tidak tersedia di versi MySQL yang lebih lama
            }

            $this->displayExplainResult($explainResult);

            if ($analyzeResult) {
                $this->info('');
                $this->info('EXPLAIN ANALYZE Result:');
                foreach ($analyzeResult as $row) {
                    $this->info($row->EXPLAIN ?? json_encode($row));
                }
            }

            // Jalankan query sebenarnya untuk mendapat waktu eksekusi
            $this->info('');
            $this->info('Actual Execution:');

            $startTime = microtime(true);
            $result = DB::select($sql);
            $endTime = microtime(true);

            $executionTime = round(($endTime - $startTime) * 1000, 2);
            $rowCount = count($result);

            $this->info("  Rows returned: {$rowCount}");
            $this->info("  Execution time: {$executionTime} ms");

            // Berikan rekomendasi
            $this->info('');
            $this->provideRecommendations($explainResult, $executionTime);

        } catch (\Exception $e) {
            $this->error('Error: '.$e->getMessage());

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    private function displayExplainResult(array $result): void
    {
        $this->info('EXPLAIN Result:');
        $this->info('');

        foreach ($result as $index => $row) {
            $this->info("Table #{$index}:");

            $data = [
                ['Property', 'Value', 'Interpretation'],
            ];

            // ID
            $data[] = ['id', $row->id ?? 'N/A', 'Query block identifier'];

            // Select Type
            $selectType = $row->select_type ?? 'N/A';
            $selectInterpretation = match ($selectType) {
                'SIMPLE' => 'Simple query without subqueries or unions',
                'PRIMARY' => 'Outermost query in a complex query',
                'SUBQUERY' => 'First SELECT in a subquery',
                'DERIVED' => 'Derived table (subquery in FROM clause)',
                'UNION' => 'Second or later SELECT in a UNION',
                default => ''
            };
            $data[] = ['select_type', $selectType, $selectInterpretation];

            // Table
            $data[] = ['table', $row->table ?? 'N/A', 'Table being accessed'];

            // Type (most important!)
            $type = $row->type ?? 'N/A';
            $typeInterpretation = match ($type) {
                'system' => '✓ BEST: Table has only one row',
                'const' => '✓ EXCELLENT: Single row via primary/unique key',
                'eq_ref' => '✓ VERY GOOD: One row per combination (unique key JOIN)',
                'ref' => '● GOOD: Multiple rows via non-unique index',
                'fulltext' => '● GOOD: Fulltext index used',
                'ref_or_null' => '● GOOD: Like ref, but also searches for NULL',
                'index_merge' => '◐ MODERATE: Multiple indexes merged',
                'range' => '◐ MODERATE: Index range scan',
                'index' => '◐ MODERATE: Full index scan',
                'ALL' => '✗ POOR: Full table scan - needs optimization!',
                default => 'Unknown'
            };
            $data[] = ['type', $type, $typeInterpretation];

            // Possible Keys
            $possibleKeys = $row->possible_keys ?? 'NULL';
            $data[] = ['possible_keys', $possibleKeys ?: 'NULL', 'Indexes that could be used'];

            // Key (actually used)
            $key = $row->key ?? 'NULL';
            $keyInterpretation = $key ? "Index '{$key}' is being used" : 'No index used!';
            $data[] = ['key', $key ?: 'NULL', $keyInterpretation];

            // Key Length
            $data[] = ['key_len', $row->key_len ?? 'N/A', 'Length of index used (bytes)'];

            // Ref
            $data[] = ['ref', $row->ref ?? 'N/A', 'Columns compared to index'];

            // Rows
            $rows = $row->rows ?? 'N/A';
            $data[] = ['rows', $rows, 'Estimated rows to examine'];

            // Filtered
            $filtered = $row->filtered ?? 'N/A';
            $data[] = ['filtered', $filtered.'%', 'Percentage of rows filtered by condition'];

            // Extra
            $extra = $row->Extra ?? '';
            $extraInterpretation = $this->interpretExtra($extra);
            $data[] = ['Extra', $extra ?: 'N/A', $extraInterpretation];

            $this->table(['Property', 'Value', 'Interpretation'], array_slice($data, 1));
            $this->info('');
        }
    }

    private function interpretExtra(string $extra): string
    {
        $interpretations = [];

        if (str_contains($extra, 'Using index')) {
            $interpretations[] = '✓ Covering index (data from index only)';
        }
        if (str_contains($extra, 'Using where')) {
            $interpretations[] = 'WHERE clause filters rows';
        }
        if (str_contains($extra, 'Using temporary')) {
            $interpretations[] = '⚠ Temporary table created';
        }
        if (str_contains($extra, 'Using filesort')) {
            $interpretations[] = '⚠ Extra sorting pass needed';
        }
        if (str_contains($extra, 'Using index condition')) {
            $interpretations[] = '✓ Index condition pushdown';
        }

        return implode('; ', $interpretations) ?: 'Standard execution';
    }

    private function provideRecommendations(array $explainResult, float $executionTime): void
    {
        $this->info('Recommendations:');

        $hasIssues = false;

        foreach ($explainResult as $row) {
            $type = $row->type ?? '';
            $key = $row->key ?? null;
            $extra = $row->Extra ?? '';
            $rows = $row->rows ?? 0;

            if ($type === 'ALL') {
                $hasIssues = true;
                $this->warn("  ⚠ Full table scan detected on '{$row->table}'. Consider adding an index.");
            }

            if (! $key && $row->possible_keys) {
                $hasIssues = true;
                $this->warn('  ⚠ Possible indexes exist but none used. Check query structure.');
            }

            if (str_contains($extra, 'Using filesort') && $rows > 1000) {
                $hasIssues = true;
                $this->warn('  ⚠ Filesort on large result set. Consider adding index for ORDER BY column.');
            }

            if (str_contains($extra, 'Using temporary')) {
                $hasIssues = true;
                $this->warn('  ⚠ Temporary table used. May impact performance on large datasets.');
            }
        }

        if ($executionTime > 100) {
            $hasIssues = true;
            $this->warn("  ⚠ Query execution time ({$executionTime}ms) exceeds 100ms threshold.");
        }

        if (! $hasIssues) {
            $this->info('  ✓ Query appears to be well optimized.');
        }
    }
}
