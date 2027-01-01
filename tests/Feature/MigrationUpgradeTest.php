<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * New migrations may only add, and an update must leave every row that is there as it is.
 * Runs on SQLite. For MariaDB give an empty database: UPGRADE_DB=mariadb://user:pass@127.0.0.1:3306/empty
 */
class MigrationUpgradeTest extends TestCase
{
    /** The newest migration that was live before GeckoX Site Log. Everything after it is checked. */
    private const LIVE = '2026_12_22_200000_tender_tool_product';

    /** @return list<string> */
    private function migrations(bool $new): array
    {
        return array_values(array_filter(glob(database_path('migrations/*.php')), fn (string $file) => (strcmp(basename($file, '.php'), self::LIVE) > 0) === $new));
    }

    /** What takes something away, in the part that runs on an update. @return list<string> */
    private function forbidden(string $code): array
    {
        $found = [];
        $plain = '';
        foreach (token_get_all($code) as $token) {
            [$kind, $text] = is_array($token) ? $token : [null, $token];
            if (in_array($kind, [T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            // Words in a text for people are fine, words in an SQL statement are not.
            if (in_array($kind, [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE], true)) {
                if (preg_match('/^\W*(alter|drop|rename|truncate|delete)\s/i', $text)) {
                    preg_match_all('/\b(DROP|RENAME|MODIFY|CHANGE|TRUNCATE|DELETE)\b/i', $text, $sql);
                    $found = [...$found, ...$sql[1]];
                }
                $text = "''";
            }
            $plain .= $text;
        }
        preg_match_all('/(?:->|::)(drop\w*|rename\w*|change|truncate|delete)\s*\(/i', $plain, $calls);

        return array_values(array_unique(array_map('strtolower', [...$found, ...$calls[1]])));
    }

    public function test_new_migrations_only_add(): void
    {
        $this->assertSame(['dropcolumn'], $this->forbidden('<?php $table->dropColumn("x");'));
        $this->assertSame(['change'], $this->forbidden('<?php DB::statement("alter table a change b c int");'));
        $this->assertSame([], $this->forbidden("<?php // drop\n\$table->string('x');"));
        $this->assertNotEmpty($this->migrations(true));
        foreach ($this->migrations(true) as $file) {
            $this->assertSame([], $this->forbidden(file_get_contents($file)), basename($file));
        }
    }

    public function test_an_update_keeps_every_row(): void
    {
        $url = getenv('UPGRADE_DB') ?: null;
        $file = $url ? null : tempnam(sys_get_temp_dir(), 'upgrade');
        config(['database.connections.upgrade' => $url ? ['url' => $url] + config('database.connections.mariadb') : ['database' => $file, 'url' => null] + config('database.connections.sqlite'), 'database.default' => 'upgrade']);
        DB::setDefaultConnection('upgrade');
        try {
            $this->assertSame([], $this->tables(), 'The database must be empty.');
            $this->migrate(false);
            $this->fill();
            $categories = DB::table('products')->pluck('product_category_id', 'license_product_code')->all();
            $texts = ['name', 'tagline', 'cover', 'landing', 'faqs', 'updated_at'];   // its sales page (2026_12_27_100000)
            $pages = fn () => DB::table('products')->get(['license_product_code', ...$texts])->keyBy('license_product_code')->map(fn ($row) => md5(json_encode($row)))->all();
            $page = $pages();
            $only = ['products' => array_values(array_diff(Schema::getColumnListing('products'), ['product_category_id', ...$texts]))];   // checked by themselves below
            $before = $this->sums($only);
            $this->assertNotContains([], array_column($before, 'rows'));
            foreach ([1, 2] as $run) {
                DB::table('migrations')->whereIn('migration', array_map(fn ($f) => basename($f, '.php'), $this->migrations(true)))->delete();
                $this->migrate(true);
                $after = $this->sums($only + array_map(fn ($table) => $table['columns'], $before));
                // The one row an update may touch: Tender Match Engine moves from Tools to Products.
                $moved = array_diff_assoc($categories, DB::table('products')->pluck('product_category_id', 'license_product_code')->all());
                $this->assertSame(['geckox-tender'], array_keys($moved), "Run $run: the category of a product changed.");
                $this->assertSame(['geckox-tender'], array_keys(array_diff_assoc($page, $pages())), "Run $run: the page of another product changed.");
                foreach ($before as $table => $was) {
                    $this->assertSame([], array_diff($was['columns'], $after[$table]['columns']), "Run $run: a column of $table is gone.");
                    $this->assertSame([], array_values(array_diff($was['rows'], $after[$table]['rows'])), "Run $run: a row of $table changed.");
                    $added = ['products' => 20, 'plans' => 334, 'product_niches' => 9, 'pages' => 4, 'redirects' => 1][$table] ?? 0;
                    $this->assertCount(count($was['rows']) + $added, $after[$table]['rows'], "Run $run: the number of rows of $table.");
                }
            }
        } finally {
            DB::purge('upgrade');
            $file && unlink($file);
        }
    }

    private function migrate(bool $new): void
    {
        $exit = Artisan::call('migrate', ['--database' => 'upgrade', '--force' => true, '--realpath' => true, '--path' => $this->migrations($new)]);
        $this->assertSame(0, $exit, Artisan::output());
    }

    /** @return list<string> */
    private function tables(): array
    {
        $tables = array_values(array_diff(Schema::getTableListing(Schema::getCurrentSchemaListing(), false), ['migrations']));
        sort($tables);

        return $tables;
    }

    /** Two rows in every table, whatever its columns are. */
    private function fill(): void
    {
        Schema::disableForeignKeyConstraints();
        DB::getDriverName() === 'sqlite' && DB::statement('PRAGMA ignore_check_constraints = ON');
        foreach ($this->tables() as $table) {
            foreach ([1, 2] as $n) {
                $row = [];
                foreach (Schema::getColumns($table) as $column) {
                    if ($column['auto_increment'] || $column['generation'] !== null) {
                        continue;
                    }
                    $type = strtolower($column['type']);
                    $length = preg_match('/char\((\d+)\)/', $type, $m) ? (int) $m[1] : 100;
                    $row[$column['name']] = match (true) {
                        str_starts_with($type, 'enum') => preg_match("/'([^']*)'/", $type, $e) ? $e[1] : '',
                        str_starts_with($type, 'tinyint') => $n % 2,
                        str_contains($type, 'int') => 9000 + $n,
                        (bool) preg_match('/decimal|numeric|float|double|real/', $type) => $n + 0.5,
                        (bool) preg_match('/date|timestamp/', $type) => "2026-0$n-01".($type === 'date' ? '' : ' 10:00:00'),
                        $type === 'time' => "0$n:00:00",
                        $type === 'year' => 2020 + $n,
                        str_contains($type, 'blob') || str_contains($type, 'binary') => "$n",
                        // MariaDB keeps JSON as long text and checks it.
                        str_contains($type, 'text') || $type === 'json' => json_encode(['n' => "$n নমুনা"], JSON_UNESCAPED_UNICODE),
                        default => mb_substr("$n-{$column['name']}-নমুনা", 0, $length),
                    };
                }
                DB::table($table)->insert($row);
            }
        }
    }

    /**
     * @param  array<string, list<string>>  $only  the columns that count
     * @return array<string, array{columns: list<string>, rows: list<string>}>
     */
    private function sums(array $only = []): array
    {
        $sums = [];
        foreach ($this->tables() as $table) {
            $columns = Schema::getColumnListing($table);
            $kept = $only[$table] ?? $columns;
            $sums[$table] = ['columns' => $columns, 'rows' => DB::table($table)->get()->map(fn ($row) => hash('sha256', json_encode(array_map(fn ($c) => $row->$c === null ? null : (string) $row->$c, $kept))))->all()];
        }

        return $sums;
    }
}
