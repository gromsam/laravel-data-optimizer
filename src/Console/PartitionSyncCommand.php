<?php

namespace LaravelDataOptimizer\Console;

use Illuminate\Console\Command;
use LaravelDataOptimizer\Database\PartitionManager;

class PartitionSyncCommand extends Command
{
    protected $signature = 'data-optimizer:partition-sync
                            {tables?* : Optional table names to sync (default: from config)}';

    protected $description = 'Create missing partitions for configured tables (cron-ready)';

    public function handle(PartitionManager $manager): int
    {
        $tables = $this->argument('tables');
        if (empty($tables)) {
            $tables = config('data-optimizer.partition.tables', []);
        }
        if (empty($tables)) {
            $this->warn('No tables to sync. Pass table names: php artisan data-optimizer:partition-sync reports logs');
            return self::SUCCESS;
        }

        $types = ['monthly', 'weekly'];
        $failed = 0;

        foreach ($tables as $table) {
            foreach ($types as $type) {
                try {
                    if ($type === 'monthly') {
                        $manager->createMonthly($table);
                    } else {
                        $manager->createWeekly($table);
                    }
                    $this->line("Synced [{$table}] ({$type}).");
                } catch (\Throwable $e) {
                    $this->error("[{$table}] {$type}: " . $e->getMessage());
                    $failed++;
                }
            }
        }

        if ($failed > 0) {
            return self::FAILURE;
        }
        $this->info('Partition sync completed.');
        return self::SUCCESS;
    }
}
