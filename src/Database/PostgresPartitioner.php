<?php

namespace LaravelDataOptimizer\Database;

use Illuminate\Support\Facades\DB;

class PostgresPartitioner
{
    public function createMonthly(string $table, string $column): void
    {
        $periods = $this->getMonthlyPeriods();
        $existing = $this->getExistingMonthlyPartitions($table);

        foreach ($periods as $period) {
            $childTable = $table . '_' . str_replace('_', '-', $period);
            if (in_array($childTable, $existing)) {
                continue;
            }
            [$from, $to] = $this->monthPeriodToRange($period);
            DB::statement("CREATE TABLE IF NOT EXISTS \"{$childTable}\" PARTITION OF \"{$table}\" FOR VALUES FROM ('{$from}') TO ('{$to}')");
        }
    }

    public function createWeekly(string $table, string $column): void
    {
        $periods = $this->getWeeklyPeriods();
        $existing = $this->getExistingWeeklyPartitions($table);

        foreach ($periods as $period) {
            $childTable = $table . '_' . str_replace('_', '-', $period);
            if (in_array($childTable, $existing)) {
                continue;
            }
            [$from, $to] = $this->weekPeriodToRange($period);
            DB::statement("CREATE TABLE IF NOT EXISTS \"{$childTable}\" PARTITION OF \"{$table}\" FOR VALUES FROM ('{$from}') TO ('{$to}')");
        }
    }

    private function getMonthlyPeriods(): array
    {
        $futurePeriods = (int) config('data-optimizer.partition.future_periods', 3);
        $periods = [];
        $date = now()->startOfMonth();
        for ($i = 0; $i <= $futurePeriods; $i++) {
            $periods[] = $date->format('Y_m');
            $date->addMonth();
        }
        return $periods;
    }

    private function getWeeklyPeriods(): array
    {
        $futurePeriods = (int) config('data-optimizer.partition.future_periods', 3);
        $periods = [];
        $date = now()->startOfWeek();
        for ($i = 0; $i <= $futurePeriods; $i++) {
            $periods[] = $date->format('Y_W');
            $date->addWeek();
        }
        return $periods;
    }

    private function monthPeriodToRange(string $period): array
    {
        [$year, $month] = explode('_', $period);
        $from = "{$year}-{$month}-01";
        $to = (new \DateTime("{$from} +1 month"))->format('Y-m-d');
        return [$from, $to];
    }

    private function weekPeriodToRange(string $period): array
    {
        [$year, $week] = explode('_', $period);
        $date = (new \DateTime())->setISODate((int) $year, (int) $week);
        $from = $date->format('Y-m-d');
        $to = (clone $date)->modify('+1 week')->format('Y-m-d');
        return [$from, $to];
    }

    private function getExistingMonthlyPartitions(string $table): array
    {
        $rows = DB::select(
            "SELECT inhrelid::regclass::text AS child FROM pg_inherits WHERE inhparent = ?::regclass",
            [$table]
        );
        return array_map(fn ($r) => preg_replace('#^[^.]+\\.#"?(.+)"?$#', '$1', $r->child), $rows);
    }

    private function getExistingWeeklyPartitions(string $table): array
    {
        return $this->getExistingMonthlyPartitions($table);
    }
}
