<?php

/**
 * MigrationRunner – Schema-driven database migration engine
 *
 * Reads *.schema.json files, generates CREATE TABLE SQL, and tracks
 * which schemas have been migrated in a `migrations` meta-table.
 *
 * Commands (via CLI):
 *   migrate          – run all pending migrations
 *   migrate:fresh    – drop all tables defined in schemas and re-run
 *   migrate:rollback – drop tables for the last batch of migrations
 *
 * Usage:
 *   $runner = new MigrationRunner();
 *   $runner->migrate();
 */

declare(strict_types=1);

namespace Core;

/**
 * Class MigrationRunner
 */
class MigrationRunner
{
    /** @var Database */
    private Database $db;

    /** @var SchemaManager */
    private SchemaManager $schemaManager;

    public function __construct()
    {
        $this->db            = Database::getInstance();
        $this->schemaManager = new SchemaManager();
    }

    // ── Commands ──────────────────────────────────────────────────────────────

    /**
     * Run all migrations that have not yet been applied.
     *
     * Creates the migrations tracking table on first run.
     * Outputs a line to STDOUT for each migration.
     *
     * @return void
     */
    public function migrate(): void
    {
        $this->ensureMigrationsTable();

        $schemas = $this->schemaManager->loadAll();
        $batch   = $this->getNextBatch();

        $migrated = 0;
        foreach ($schemas as $module => $schema) {
            $name = strtolower($module);

            if ($this->hasRun($name)) {
                echo "  SKIP   {$name} (already migrated)\n";
                continue;
            }

            $sql = $this->schemaManager->generateCreateTable($schema);
            $this->db->execute($sql);
            $this->recordMigration($name, $batch);

            echo "  MIGRATE {$name}\n";
            $migrated++;
        }

        if ($migrated === 0) {
            echo "  Nothing to migrate.\n";
        } else {
            echo "  Migrated {$migrated} schema(s) in batch {$batch}.\n";
        }
    }

    /**
     * Drop all schema tables and re-run all migrations from scratch.
     *
     * ⚠ DESTRUCTIVE – all data will be lost.
     *
     * @return void
     */
    public function fresh(): void
    {
        $this->ensureMigrationsTable();

        $schemas = $this->schemaManager->loadAll();

        // Drop tables in reverse order to handle FK dependencies
        foreach (array_reverse($schemas) as $schema) {
            $table = $schema['tableName'];
            $this->db->execute("DROP TABLE IF EXISTS `{$table}`");
            echo "  DROP   {$table}\n";
        }

        // Wipe the migration log
        $this->db->execute('DELETE FROM migrations');

        echo "  All tables dropped. Re-running migrations...\n\n";
        $this->migrate();
    }

    /**
     * Roll back the most recent batch of migrations.
     *
     * Drops the tables that were created in the last batch.
     *
     * @return void
     */
    public function rollback(): void
    {
        $this->ensureMigrationsTable();

        $batch = $this->getLastBatch();
        if ($batch === 0) {
            echo "  Nothing to rollback.\n";
            return;
        }

        $migrations = $this->db->table('migrations')
            ->where('batch', $batch)
            ->orderBy('id', 'DESC')
            ->get();

        // Load all schemas to find table names
        $schemas = $this->schemaManager->loadAll();

        foreach ($migrations as $migration) {
            $module = studly_case($migration['migration']);
            $schema = $schemas[$module] ?? null;

            if ($schema !== null) {
                $table = $schema['tableName'];
                $this->db->execute("DROP TABLE IF EXISTS `{$table}`");
                echo "  ROLLBACK {$migration['migration']} (dropped `{$table}`)\n";
            }

            $this->db->table('migrations')
                ->where('id', $migration['id'])
                ->delete();
        }
    }

    // ── Private Helpers ───────────────────────────────────────────────────────

    /**
     * Create the migrations tracking table if it does not already exist.
     *
     * @return void
     */
    private function ensureMigrationsTable(): void
    {
        $sql = <<<SQL
        CREATE TABLE IF NOT EXISTS `migrations` (
            `id`        INT AUTO_INCREMENT PRIMARY KEY,
            `migration` VARCHAR(255) NOT NULL,
            `batch`     INT NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        SQL;

        $this->db->execute($sql);
    }

    /**
     * Check whether a migration has already been recorded.
     *
     * @param  string $name Migration name (lowercase module name).
     * @return bool
     */
    private function hasRun(string $name): bool
    {
        $row = $this->db->table('migrations')
            ->where('migration', $name)
            ->first();

        return $row !== null;
    }

    /**
     * Record a migration as completed.
     *
     * @param  string $name
     * @param  int    $batch
     * @return void
     */
    private function recordMigration(string $name, int $batch): void
    {
        $this->db->table('migrations')->insert([
            'migration' => $name,
            'batch'     => $batch,
        ]);
    }

    /**
     * Return the batch number for the next migration run.
     *
     * @return int
     */
    private function getNextBatch(): int
    {
        return $this->getLastBatch() + 1;
    }

    /**
     * Return the batch number used in the most recent migration run (0 if none).
     *
     * @return int
     */
    private function getLastBatch(): int
    {
        $row = $this->db->query('SELECT MAX(batch) as max_batch FROM migrations')[0] ?? [];
        return (int) ($row['max_batch'] ?? 0);
    }
}
