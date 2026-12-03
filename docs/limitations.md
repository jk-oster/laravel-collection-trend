---
type: Concept
title: Limitations
description: Collection input, memory cost, date parsing, timezone behavior, interval alignment, and differences from flowframe/laravel-trend.
resource: src/CollectionTrend.php
tags: [laravel, collections, trends, limitations]
timestamp: 2026-12-03T18:00:00+01:00
editLink: true
prev:
  text: Reference
  link: /reference.html
---

These limits follow from the implementation in `src/CollectionTrend.php`. None of them is a configuration option.

## Collection input, not a query

The constructor accepts `Collection|array` only. An Eloquent builder or a model class throws a `TypeError`. Load the rows first:

```php
$orders = Order::query()->where('status', 'paid')->get();

$trend = CollectionTrend::make($orders)
    ->between(Carbon::parse('2022-01-02'), Carbon::parse('2022-01-05'))
    ->perDay()
    ->count();
```

Aggregation happens in PHP. The database only filters and returns rows. A large table with a narrow result set is fine; a large table with a wide result set is not.

## Memory

The instance keeps the whole input collection. Filtering, grouping, and mapping create intermediate collections, and the placeholder series adds one object per interval step. Peak memory grows with the number of items plus buckets.

For large datasets, reduce the rows and columns before calling `make()`, and keep the range close to the number of points you intend to plot.

## Date parsing and time bounds

A date string is passed to `Carbon::parse()` with no format hint. `2022-01-02` becomes midnight in the application timezone. A value that Carbon cannot read throws `Carbon\Exceptions\InvalidFormatException`.

Both bounds are inclusive and compared as exact timestamps:

```php
$trend = CollectionTrend::make($orders)
    ->between(
        start: Carbon::parse('2022-01-02'),
        end: Carbon::parse('2022-01-05'),
    )
    ->perDay()
    ->count();
```

This range includes 2022-01-05 at 00:00:00 and excludes the rest of that day. Use `Carbon::parse('2022-01-05')->endOfDay()` when the end date means the whole day. The same applies to `now()`: it is a single instant, not the end of today.

An end before the start is not validated. No placeholders are generated, Carbon swaps the bounds for the item filter, and gaps are not filled.

## Timezones

The package performs no timezone conversion. Each item is formatted with the timezone on its own Carbon instance, and the bounds keep theirs. An item at `2022-01-02 23:30:00+00:00` falls into the `2022-01-02` bucket even when the bounds use `Europe/Vienna`, where that instant is already 2022-01-03.

Convert dates to one timezone before calling `make()` when the input can mix timezones:

```php
$orders = $orders->map(function ($order) {
    $order['created_at'] = Carbon::parse($order['created_at'])->setTimezone('Europe/Vienna');

    return $order;
});
```

## Interval alignment

The placeholder series is built with `CarbonPeriod::between($start, $end)->interval("1 {$interval}")`. Each step adds one interval to the start date, so an unaligned start can skip a bucket.

Weeks:

```php
CollectionTrend::make([])
    ->between(Carbon::parse('2022-01-02'), Carbon::parse('2022-01-20'))
    ->perWeek()
    ->count();

// 2021-W52, 2022-W01, 2022-W02
```

2022-01-02 is a Sunday, so the seven-day steps land on Sundays. The range reaches 2022-01-20, which is in ISO week 3, but there is no step in that week. Starting on Monday 2022-01-03 produces `2022-W01`, `2022-W02`, and `2022-W03`.

Months:

```php
CollectionTrend::make([])
    ->between(Carbon::parse('2022-01-31'), Carbon::parse('2022-04-30'))
    ->perMonth()
    ->count();

// 2022-01, 2022-03, 2022-04
```

Adding one month to 2022-01-31 lands in March, so February is skipped. Starting on the first of the month avoids this.

Start week ranges on a Monday and month ranges on the first day. Days, hours, and minutes do not have this problem.

## Week labels

`perWeek()` formats with `GGGG-[W]WW`, which is the ISO week-year plus the week number. 2022-01-02 is `2021-W52`, not `2022-W52`. Use the label as an opaque string; do not parse the year from it as a calendar year.

## Date column errors

A missing or null date from a string column throws an `Error`:

```text
Invalid date column: "created_at". Defined date column did not match any column in the collection item or returned null.
```

A Closure that returns `null` throws a different `Error`:

```text
Object of class Closure could not be converted to string
```

The error path concatenates the Closure into the message, so the intended text is replaced. Check for `null` inside the Closure if that is possible.

Before either error, PHP emits a warning for an undefined array key or object property. `Error` is not an `Exception`, so `catch (Exception $e)` does not catch it.

## Count and filler

`count()` ignores the `$filler` argument. `count('*', -1)` and `count('total', -1)` both use `0` for empty buckets. Call `aggregate(null, 'count', -1)` when a different filler is required.

## Value typing

Values pass through a return type of `int|float|bool|null` under weak typing. Numeric strings are converted. A non-numeric string becomes `true`, so `sum()` adds `1` instead of failing. Cast inside the Closure when the value type matters.

A Closure that returns an array or an object throws a `TypeError`.

## Compatibility with flowframe/laravel-trend

The packages share method names but not the full API.

| Area | flowframe/laravel-trend | Collection Trend |
| --- | --- | --- |
| Start | `Trend::model()` or `Trend::query()` | `CollectionTrend::make()` or `::collect()` |
| Input | Eloquent builder | array or `Collection` |
| Aggregation | SQL on the database driver | PHP on the collection |
| Average | `average('column')` | `avg('column')` |
| Median | not provided | `median('column')` |
| Week label | `Y-W`, for example `2022-52` | ISO week-year, for example `2021-W52` |
| Result class | `Flowframe\Trend\TrendValue` | `JkOster\CollectionTrend\CollectionTrendValue` |
| Date alias | `dateAlias()` | not provided |
| Value source | column name | column name or `Closure` |
| Date source | column name | column name or `Closure` |
| Missing buckets | always `0` | `int` filler, except `count()` |
| Database drivers | MySQL, MariaDB, SQLite, PostgreSQL | none, input is already loaded |

A call like `Trend::model(Order::class)->perMonth()->average('total')` becomes:

```php
CollectionTrend::make(Order::query()->get())
    ->between($start, $end)
    ->perMonth()
    ->avg('total');
```

The query now returns every row, so apply the filters and column selection before `get()`.

## Facade alias

`composer.json` registers the alias `CollectionTrend` for `JkOster\CollectionTrend\Facades\CollectionTrend`. That class is not present in `src/`, so the alias does not resolve. Import the class directly:

```php
use JkOster\CollectionTrend\CollectionTrend;
```
