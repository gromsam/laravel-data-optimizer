<?php

namespace LaravelDataOptimizer\Database;

use Illuminate\Support\Facades\DB;

class PartitionManager
{
    protected array $partitioners = [];

    public function createMonthly(string $table): void
    {
        $driver = $this->getDriver();
        $column = config('data-optimizer.partition.column', 'created_at');
        $this->getPartitioner($driver)->createMonthly($table, $column);
    }

    public function createWeekly(string $table): void
    {
        $driver = $this->getDriver();
        $column = config('data-optimizer.partition.column', 'created_at');
        $this->getPartitioner($driver)->createWeekly($table, $column);
    }

    protected function getDriver(): string
    {
        $driver = DB::connection()->getDriverName();
        $allowed = config('data-optimizer.database.drivers', ['mysql', 'pgsql']);
        if (! in_array($driver, $allowed)) {
            throw new \RuntimeException("Driver [{$driver}] is not supported. Allowed: " . implode(', ', $allowed));
        }
        return $driver;
    }

    protected function getPartitioner(string $driver): MySqlPartitioner|PostgresPartitioner
    {
        if (! isset($this->partitioners[$driver])) {
            $this->partitioners[$driver] = match ($driver) {
                'mysql' => new MySqlPartitioner(),
                'pgsql' => new PostgresPartitioner(),
                default => throw new \RuntimeException("Partitioner for driver [{$driver}] not found."),
            };
        }
        return $this->partitioners[$driver];
    }
}
