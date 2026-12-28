<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Updates the medicines table from the Egyptian Drug Database
 * (https://github.com/karem505/egyptian-drug-database, CC0): current EGP
 * prices, plus active ingredient / manufacturer / route where ours is blank.
 *
 * Matching is by trade name — exact (case and spacing ignored), else "loose"
 * (letters and digits only, so "250mg/5ml susp 60 ml" = "250 mg/5ml susp. 60ml")
 * when that loose name points at exactly one dataset drug.
 *
 * Price rules: a changed price moves the old one into `oldprice`. Increases
 * are applied; decreases only down to --max-drop (default: half the current
 * price) — bigger drops in that dataset are mostly errors (e.g. 34,000,000 →
 * 3.4) and are listed in the report for a person to check instead.
 *
 * Arabic names are never overwritten (ours are fuller), and nothing is
 * inserted: drugs missing from our table are only counted.
 *
 * Dry run by default; --apply writes. Updated rows are tagged in
 * `lastupdatingadmin` so they can be found (or reverted from the backup).
 */
class SyncEgyptianDrugDatabase extends Command
{
    protected $signature = 'medicines:sync-egyptian-drug-db
        {csv? : Path to egyptian-drugs.csv (downloaded from GitHub when omitted)}
        {--apply : Write the changes (without it nothing is changed)}
        {--connection= : Database connection (default: the default connection)}
        {--max-drop=0.5 : Smallest new/old price ratio applied automatically}
        {--report= : Where to write the CSV of skipped big price drops}';

    protected $description = 'Update medicine prices and blank details from the Egyptian Drug Database';

    private const SOURCE_URL = 'https://raw.githubusercontent.com/karem505/egyptian-drug-database/main/data/egyptian-drugs.csv';

    private const TAG = 'egyptian-drug-database';

    public function handle(): int
    {
        $rows = $this->readDataset($this->argument('csv'));
        if ($rows === null) {
            return self::FAILURE;
        }

        [$exact, $loose] = $this->index($rows);
        $db = DB::connection($this->option('connection') ?: null);
        $maxDrop = (float) $this->option('max-drop');
        $nowMs = (string) round(microtime(true) * 1000);

        $stats = array_fill_keys([
            'medicines', 'matched_exact', 'matched_loose', 'unmatched',
            'price_up', 'price_down', 'price_set', 'price_same', 'big_drop_skipped',
            'filled_ingredient', 'filled_company', 'filled_route', 'rows_updated',
        ], 0);
        $skipped = [];
        $matchedDatasetKeys = [];
        $updates = [];

        $db->table('medicines')
            ->select('id', 'name', 'price', 'active_ingredient', 'company', 'route')
            ->orderBy('id')
            ->chunk(2000, function ($medicines) use (&$stats, &$skipped, &$updates, &$matchedDatasetKeys, $exact, $loose, $maxDrop, $nowMs) {
                foreach ($medicines as $m) {
                    $stats['medicines']++;

                    $key = self::exactKey($m->name);
                    $source = $exact[$key] ?? null;
                    if ($source) {
                        $stats['matched_exact']++;
                    } elseif (($candidates = $loose[self::looseKey($m->name)] ?? []) && count($candidates) === 1) {
                        $source = reset($candidates);
                        $stats['matched_loose']++;
                    } else {
                        $stats['unmatched']++;
                        continue;
                    }
                    $matchedDatasetKeys[self::exactKey($source['commercial_name_en'])] = true;

                    $change = [];

                    $new = is_numeric($source['price_egp'] ?? null) ? round((float) $source['price_egp'], 2) : null;
                    $old = $m->price === null ? null : (float) $m->price;
                    if ($new !== null && $new > 0) {
                        if ($old === null || $old <= 0) {
                            $change['price'] = $new;
                            $stats['price_set']++;
                        } elseif (abs($new - $old) < 0.005) {
                            $stats['price_same']++;
                        } elseif ($new < $old && $new / $old < $maxDrop) {
                            $stats['big_drop_skipped']++;
                            $skipped[] = [$m->id, $m->name, $old, $new, round($new / $old, 3)];
                        } else {
                            $change['oldprice'] = $old;
                            $change['price'] = $new;
                            $stats[$new > $old ? 'price_up' : 'price_down']++;
                        }
                    }

                    foreach (['active_ingredient' => 'scientific_name', 'company' => 'manufacturer', 'route' => 'route'] as $ours => $theirs) {
                        // A value longer than the column is left out rather than cut:
                        // a truncated ingredient list would silently drop ingredients.
                        if (! filled($m->{$ours}) && filled($source[$theirs] ?? null) && mb_strlen(trim($source[$theirs])) <= 255) {
                            $change[$ours] = mb_strtolower(trim($source[$theirs]));
                            $stats['filled_'.($ours === 'active_ingredient' ? 'ingredient' : $ours)]++;
                        }
                    }

                    if ($change) {
                        $change['date_updated'] = $nowMs;
                        $change['lastupdatingadmin'] = self::TAG;
                        $updates[$m->id] = $change;
                    }
                }
            });

        $stats['rows_updated'] = count($updates);
        $notInOurs = count(array_diff_key($exact, $matchedDatasetKeys));

        $this->table(['', 'count'], collect($stats)->map(fn ($v, $k) => [str_replace('_', ' ', $k), number_format($v)])->values()->all());
        $this->line("Dataset drugs not found in our table (not inserted): {$notInOurs}");

        $report = $this->option('report') ?: storage_path('app/imports/egyptian-drug-db-skipped-'.date('Y-m-d').'.csv');
        @mkdir(dirname($report), 0775, true);
        $fh = fopen($report, 'w');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, ['medicine_id', 'name', 'our_price', 'dataset_price', 'ratio']);
        foreach ($skipped as $row) {
            fputcsv($fh, $row);
        }
        fclose($fh);
        $this->line('Skipped big price drops listed in: '.$report);

        if (! $this->option('apply')) {
            $this->warn('Dry run — nothing changed. Re-run with --apply to write '.number_format(count($updates)).' rows.');

            return self::SUCCESS;
        }

        $db->transaction(function () use ($db, $updates) {
            $now = now();
            foreach ($updates as $id => $change) {
                $db->table('medicines')->where('id', $id)->update($change + ['updated_at' => $now]);
            }
        });

        $this->info('Updated '.number_format(count($updates)).' medicines.');

        return self::SUCCESS;
    }

    /** @return array<int, array<string, string>>|null */
    private function readDataset(?string $path): ?array
    {
        if ($path === null) {
            $path = storage_path('app/imports/egyptian-drugs.csv');
            @mkdir(dirname($path), 0775, true);
            $this->line('Downloading '.self::SOURCE_URL);
            $response = Http::timeout(120)->get(self::SOURCE_URL);
            if (! $response->successful()) {
                $this->error('Download failed: HTTP '.$response->status());

                return null;
            }
            file_put_contents($path, $response->body());
        }

        if (! is_readable($path)) {
            $this->error("Cannot read {$path}");

            return null;
        }

        $fh = fopen($path, 'r');
        $header = fgetcsv($fh);
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        foreach (['commercial_name_en', 'scientific_name', 'manufacturer', 'route', 'price_egp'] as $column) {
            if (! in_array($column, $header, true)) {
                $this->error("Unexpected file: column [{$column}] is missing.");

                return null;
            }
        }

        $rows = [];
        while (($line = fgetcsv($fh)) !== false) {
            if (count($line) === count($header)) {
                $rows[] = array_combine($header, $line);
            }
        }
        fclose($fh);
        $this->line('Dataset rows: '.number_format(count($rows)));

        return $rows;
    }

    /** @return array{0: array<string, array>, 1: array<string, array<string, array>>} */
    private function index(array $rows): array
    {
        $exact = [];
        $loose = [];
        foreach ($rows as $row) {
            $key = self::exactKey($row['commercial_name_en']);
            $exact[$key] ??= $row; // the first of the handful of duplicate names
            $loose[self::looseKey($row['commercial_name_en'])][$key] = $exact[$key];
        }

        return [$exact, $loose];
    }

    private static function exactKey(?string $name): string
    {
        return preg_replace('/\s+/', ' ', mb_strtolower(trim((string) $name)));
    }

    private static function looseKey(?string $name): string
    {
        return preg_replace('/[^a-z0-9]/', '', mb_strtolower((string) $name));
    }
}
