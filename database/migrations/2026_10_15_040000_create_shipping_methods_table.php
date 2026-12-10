<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const LEGACY_MIGRATION = '2026_10_15_045246_create_shipping_methods_table';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $ran = app('migration.repository')->getRan();
        if (in_array(self::LEGACY_MIGRATION, $ran, true)) {
            $this->validateLegacyTable(in_array('2026_12_03_000006_add_store_isolation', $ran, true));

            return;
        }

        if (Schema::hasTable('shipping_methods')) {
            throw new RuntimeException('Unexpected shipping_methods table without the original migration in the ledger.');
        }

        Schema::create('shipping_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->decimal('cost', 10, 2)->default(0);
            $table->unsignedInteger('estimated_days');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        throw new LogicException('Shipping migration is forward-only. A rollback cannot safely decide whether the table predates this migration.');
    }

    private function validateLegacyTable(bool $storeScoped): void
    {
        $postgres = DB::getDriverName() === 'pgsql';
        $columns = array_column(Schema::getColumns('shipping_methods'), null, 'name');
        $timestamp = $postgres ? ['timestamp without time zone', 'timestamp(0) without time zone'] : ['datetime'];
        $expected = [
            'id' => [$postgres ? 'bigint' : 'integer', false],
            'name' => [$postgres ? 'character varying(255)' : 'varchar', false],
            'cost' => [$postgres ? 'numeric(10,2)' : 'numeric', false],
            'estimated_days' => ['integer', false],
            'deleted_at' => [$timestamp, true],
            'created_at' => [$timestamp, true],
            'updated_at' => [$timestamp, true],
        ];
        if ($storeScoped !== isset($columns['store_id'])) {
            throw new RuntimeException('The shipping_methods store scope does not match the migration ledger.');
        }
        if ($storeScoped) {
            $expected['store_id'] = [$postgres ? 'bigint' : 'integer', false];
        }

        foreach ($expected as $name => [$type, $nullable]) {
            $column = $columns[$name] ?? null;
            if ($column === null || ! in_array($column['type'], (array) $type, true) || $column['nullable'] !== $nullable
                || $column['generation'] !== null) {
                throw new RuntimeException("Incompatible shipping_methods column: {$name}. Verify the legacy schema before migrating.");
            }
        }

        $uniqueColumns = $storeScoped ? ['store_id', 'name'] : ['name'];
        $uniqueName = 'shipping_methods_'.implode('_', $uniqueColumns).'_unique';
        $indexes = collect(Schema::getIndexes('shipping_methods'));
        $primary = $indexes->contains(fn (array $index) => $index['primary'] && $index['columns'] === ['id']);
        $unique = $indexes->contains(fn (array $index) => $index['unique']
            && $index['columns'] === $uniqueColumns && $index['name'] === $uniqueName);
        if (! $columns['id']['auto_increment'] || ! $primary || ! $unique
            || ! preg_match("/\\A'?(?:0(?:\\.0+)?)'?(?:::numeric)?\\z/", (string) $columns['cost']['default'])) {
            throw new RuntimeException('Incompatible shipping_methods keys or cost default. Verify the legacy schema before migrating.');
        }

        if ($postgres && DB::selectOne(
            'select 1 from pg_index where indrelid = to_regclass(?) and indexrelid = to_regclass(?)'
            .' and indisvalid and indpred is null and indexprs is null',
            ['shipping_methods', $uniqueName],
        ) === null) {
            throw new RuntimeException('The legacy shipping_methods unique index must cover the full table.');
        }

        if ($storeScoped && ! $this->foreignKeyExists('shipping_methods', 'store_id', 'stores')) {
            throw new RuntimeException('The legacy shipping_methods.store_id foreign key is missing.');
        }

        if (Schema::hasTable('sale_orders') && ! $this->foreignKeyExists('sale_orders', 'shipping_method_id', 'shipping_methods')) {
            throw new RuntimeException('The legacy sale_orders.shipping_method_id foreign key is missing.');
        }
    }

    private function foreignKeyExists(string $table, string $column, string $target): bool
    {
        return collect(Schema::getForeignKeys($table))->contains(fn (array $key) =>
            $key['columns'] === [$column] && $key['foreign_table'] === $target && $key['foreign_columns'] === ['id']);
    }
};
