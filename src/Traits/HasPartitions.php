<?php

namespace LaravelDataOptimizer\Traits;

use LaravelDataOptimizer\Database\PartitionManager;

trait HasPartitions
{
    public static function createMonthlyPartitions(): void
    {
        $instance = new static;
        $table = $instance->getTable();
        (new PartitionManager())->createMonthly($table);
    }

    public static function createWeeklyPartitions(): void
    {
        $instance = new static;
        $table = $instance->getTable();
        (new PartitionManager())->createWeekly($table);
    }
}
