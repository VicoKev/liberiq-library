<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Imports Benin's official territorial subdivisions (département > commune > arrondissement >
 * quartier) from the raw MySQL dump in database/seeders/sql/decoupage_territorial_benin.sql.
 *
 * The dump can't be run as-is (MySQL-only DDL, and this app uses UUID primary keys rather than
 * the dump's plain auto-increment ids), so this parses each INSERT's value tuples with a regex
 * and re-inserts them under fresh UUIDs, remapping the dump's numeric ids to those UUIDs as it
 * goes so each level's foreign key points at the right parent.
 */
final class DecoupageTerritorialBeninSeeder extends Seeder
{
    public function run(): void
    {
        $sql = File::get(database_path('seeders/sql/decoupage_territorial_benin.sql'));

        $departementIds = $this->importLevel($sql, 'departement', fn (array $row, array $parentIds): array => [
            'name' => $row['name'],
        ]);

        $communeIds = $this->importLevel($sql, 'commune', fn (array $row, array $parentIds): array => [
            'name' => $row['name'],
            'departement_id' => $parentIds[$row['parent']],
        ], $departementIds);

        $arrondissementIds = $this->importLevel($sql, 'arrondissement', fn (array $row, array $parentIds): array => [
            'name' => $row['name'],
            'commune_id' => $parentIds[$row['parent']],
        ], $communeIds);

        $this->importLevel($sql, 'quartier', fn (array $row, array $parentIds): array => [
            'name' => $row['name'],
            'arrondissement_id' => $parentIds[$row['parent']],
        ], $arrondissementIds);
    }

    /**
     * Parses every `INSERT INTO <table> ... VALUES (...), (...), ...;` block for the given table
     * (there can be more than one, e.g. quartier is inserted in three separate batches in the
     * dump), inserts the rows under fresh UUIDs, and returns a [dump id => new uuid] map.
     *
     * @param  (callable(array{name: string, parent: int}, array<int, string>): array<string, string>)  $mapRow
     * @param  array<int, string>  $parentIds
     * @return array<int, string>
     */
    private function importLevel(string $sql, string $table, callable $mapRow, array $parentIds = []): array
    {
        $ids = [];
        $rows = [];
        $now = now();

        preg_match_all(
            '/INSERT INTO\s*`?'.preg_quote($table, '/').'`?\s*\([^)]*\)\s*VALUES\s*(.*?);/is',
            $sql,
            $blocks,
        );

        // Matched directly against each block rather than first splitting on "(...)": several
        // quartier names contain their own parentheses (e.g. "KATAKENON (KAKA TEHOU)"), which a
        // naive non-nested-paren split breaks apart. The quoted-string group here happily
        // swallows any character — including parens — up to the real closing quote.
        foreach ($blocks[1] as $block) {
            preg_match_all("/\((\d+),\s*'((?:[^']|'')*)'(?:,\s*(\d+))?\)/", $block, $tuples, PREG_SET_ORDER);

            foreach ($tuples as $parts) {
                $dumpId = (int) $parts[1];
                $name = str_replace("''", "'", $parts[2]);
                $parentDumpId = isset($parts[3]) && $parts[3] !== '' ? (int) $parts[3] : null;

                $uuid = (string) Str::uuid();
                $ids[$dumpId] = $uuid;

                $rows[] = [
                    'id' => $uuid,
                    ...$mapRow(['name' => $name, 'parent' => $parentDumpId ?? 0], $parentIds),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table($table.'s')->insert($chunk);
        }

        $this->command?->info(sprintf('%s: %d lignes importées.', $table, count($rows)));

        return $ids;
    }
}
