# laravel-data-optimizer

Laravel package to create monthly and weekly table partitions for large tables (millions of rows). Supports MySQL and PostgreSQL.

## Installation

```bash
composer require gromsam/laravel-data-optimizer
```

Publish config (optional):

```bash
php artisan vendor:publish --tag=data-optimizer-config
```

## Configuration

Edit `config/data-optimizer.php`:

- **database.drivers** — `['mysql', 'pgsql']`: allowed DB drivers
- **partition.future_periods** — `3`: how many future periods to create (e.g. 3 months ahead)
- **partition.column** — `'created_at'`: column used for partitioning
- **partition.tables** — `[]`: table names for `data-optimizer:partition-sync` (optional, for cron)

## Usage

### 1. Модель и создание партиций

Подключите trait к модели таблицы, по которой будете партиционировать (колонка из конфига — по умолчанию `created_at`):

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LaravelDataOptimizer\Traits\HasPartitions;

class Report extends Model
{
    use HasPartitions;

    protected $table = 'reports';
    // created_at используется для партиций из config/data-optimizer.php
}
```

**Создание партиций:**

- Вручную по одной таблице:
  ```bash
  php artisan data-optimizer:partition reports monthly
  php artisan data-optimizer:partition reports weekly
  ```
- Из кода (например, после миграции или в консольной команде):
  ```php
  Report::createMonthlyPartitions();
  Report::createWeeklyPartitions();
  ```
- Массовая синхронизация (cron): создаёт недостающие партиции на `future_periods` вперёд:
  ```bash
  php artisan data-optimizer:partition-sync reports
  php artisan data-optimizer:partition-sync reports logs
  ```
  Либо укажите таблицы в конфиге `partition.tables` и запускайте без аргументов.

### 2. Работа с данными в партиционированной таблице

Партиции прозрачны для приложения: вы работаете с одной таблицей и одной моделью. СУБД сама выбирает нужные партиции (partition pruning) по условиям в `WHERE`.

```php
// Обычные запросы — партиция выбирается автоматически по дате
$reports = Report::where('created_at', '>=', now()->subMonths(2))->get();

// Scope по периоду (удобно для партиций по месяцам)
class Report extends Model
{
    use HasPartitions;

    public function scopeForMonth($query, $year, $month)
    {
        return $query->whereBetween('created_at', [
            "{$year}-{$month}-01 00:00:00",
            (new \DateTime("{$year}-{$month}-01"))->modify('last day of this month')->format('Y-m-d 23:59:59'),
        ]);
    }
}

// Использование
Report::forMonth(2025, 12)->get();
```

Вставка и обновление — как обычно; Laravel и СУБД пишут в нужную партицию по значению колонки партиционирования:

```php
Report::create([...]); // created_at попадёт в нужную партицию
```

### 3. Пагинация

Используйте стандартную пагинацию Laravel. Для больших объёмов предпочтительна пагинация по курсору, чтобы не смещать большие offset.

**Обычная пагинация (offset/limit):**

```php
// Подходит, если страницы в начале или объём не огромный
$reports = Report::latest('created_at')->paginate(50);
return view('reports.index', ['reports' => $reports]);
```

**Курсорная пагинация (рекомендуется для очень больших таблиц):**

```php
// Стабильная пагинация без больших OFFSET, хорошо сочетается с партициями
$reports = Report::orderBy('id')
    ->cursorPaginate(50);

// В blade: $reports->nextCursor() / $reports->previousCursor() для ссылок
```

**Пагинация по периоду (по одной партиции/месяцу):**

```php
// Условно «страница = месяц»: меньше данных на страницу, быстрее запросы
$year = 2025;
$month = 12;
$reports = Report::forMonth($year, $month)
    ->orderBy('created_at')
    ->paginate(100);
```

Итого: создание партиций — через команды или `Report::createMonthlyPartitions()` / `createWeeklyPartitions()`, работа с данными — как с обычной таблицей, пагинация — `paginate()` или `cursorPaginate()` в зависимости от объёма.

## Requirements

- PHP >= 8.1
- Laravel 10+
- MySQL or PostgreSQL

## Notes

- **MySQL**: The first run can convert a non-partitioned table to RANGE (TO_DAYS(column)); later runs add new partitions.
- **PostgreSQL**: The parent table must already be created as `PARTITION BY RANGE (column)`; this package only creates partition child tables.
