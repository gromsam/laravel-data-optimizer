<?php

namespace LaravelDataOptimizer\Database;

use Illuminate\Support\Facades\DB;

class MySqlPartitioner
{
    public function createMonthly(string $table, string $column): void
    {
        $periods = $this->getMonthlyPeriods();
        $existing = $this->getExistingMonthlyPartitions($table);

        if (empty($existing)) {
            $this->createInitialMonthlyPartitioning($table, $column);
            return;
        }

        foreach ($periods as $period) {
            $name = 'p' . $period;
            if (in_array($name, $existing)) {
                continue;
            }
            $bound = $this->monthPeriodToBound($period);
            DB::statement("ALTER TABLE `{$table}` ADD PARTITION (PARTITION {$name} VALUES LESS THAN ({$bound}))");
        }
    }

    public function createWeekly(string $table, string $column): void
    {
        $periods = $this->getWeeklyPeriods();
        $existing = $this->getExistingWeeklyPartitions($table);

        if (empty($existing)) {
            $this->createInitialWeeklyPartitioning($table, $column);
            return;
        }

        foreach ($periods as $period) {
            $name = 'p' . $period;
            if (in_array($name, $existing)) {
                continue;
            }
            $bound = $this->weekPeriodToBound($period);
            DB::statement("ALTER TABLE `{$table}` ADD PARTITION (PARTITION {$name} VALUES LESS THAN ({$bound}))");
        }
    }

    private function createInitialMonthlyPartitioning(string $table, string $column): void
    {
        $periods = $this->getMonthlyPeriods();
        $parts = [];
        foreach ($periods as $period) {
            $bound = $this->monthPeriodToBound($period);
            $parts[] = "PARTITION p{$period} VALUES LESS THAN ({$bound})";
        }
        $parts[] = "PARTITION p_max VALUES LESS THAN MAXVALUE";
        DB::statement("ALTER TABLE `{$table}` PARTITION BY RANGE (TO_DAYS(`{$column}`)) (" . implode(', ', $parts) . ")");
    }

    private function createInitialWeeklyPartitioning(string $table, string $column): void
    {
        $periods = $this->getWeeklyPeriods();
        $parts = [];
        foreach ($periods as $period) {
            $bound = $this->weekPeriodToBound($period);
            $parts[] = "PARTITION p{$period} VALUES LESS THAN ({$bound})";
        }
        $parts[] = "PARTITION p_max VALUES LESS THAN MAXVALUE";
        DB::statement("ALTER TABLE `{$table}` PARTITION BY RANGE (TO_DAYS(`{$column}`)) (" . implode(', ', $parts) . ")");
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

    private function monthPeriodToBound(string $period): int
    {
        [$year, $month] = explode('_', $period);
        $next = \DateTime::createFromFormat('Y-m-d', "{$year}-{$month}-01")->modify('+1 month');
        $result = DB::selectOne("SELECT TO_DAYS(?) as d", [$next->format('Y-m-d')]);
        return (int) $result->d;
    }

    private function weekPeriodToBound(string $period): int
    {
        [$year, $week] = explode('_', $period);
        $date = (new \DateTime())->setISODate((int) $year, (int) $week)->modify('+1 week');
        $result = DB::selectOne("SELECT TO_DAYS(?) as d", [$date->format('Y-m-d')]);
        return (int) $result->d;
    }

    private function getExistingMonthlyPartitions(string $table): array
    {
        $schema = DB::connection()->getDatabaseName();
        $rows = DB::select(
            "SELECT PARTITION_NAME FROM information_schema.PARTITIONS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND PARTITION_NAME IS NOT NULL",
            [$schema, $table]
        );
        return array_map(fn ($r) => $r->PARTITION_NAME, $rows);
    }

    private function getExistingWeeklyPartitions(string $table): array
    {
        return $this->getExistingMonthlyPartitions($table);
    }
}
