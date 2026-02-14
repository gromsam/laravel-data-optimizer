<?php

namespace LaravelDataOptimizer\Console;

use Illuminate\Console\Command;
use LaravelDataOptimizer\Database\PartitionManager;

class PartitionMakeCommand extends Command
{
    protected $signature = 'data-optimizer:partition
                            {table : The table name to partition}
                            {type : Partition type: monthly or weekly}';

    protected $description = 'Create monthly or weekly partitions for a table';

    public function handle(PartitionManager $manager): int
    {
        $table = $this->argument('table');
        $type = strtolower($this->argument('type'));

        if (! in_array($type, ['monthly', 'weekly'])) {
            $this->error('Type must be "monthly" or "weekly".');
            return self::FAILURE;
        }

        try {
            if ($type === 'monthly') {
                $manager->createMonthly($table);
            } else {
                $manager->createWeekly($table);
            }
            $this->info("Partitions created for table [{$table}] ({$type}).");
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
    }
}
