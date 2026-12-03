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

If you want to query the database directly, one alternative is [flowframe/laravel-trend](https://github.com/Flowframe/laravel-trend). It accepts an Eloquent builder and runs the aggregation in SQL.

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

Placeholder buckets start at the interval boundary that contains `$start`: the start of the minute, hour, day, ISO week (Monday), month, or year. `CarbonPeriod` then steps by one interval from that boundary, so the series is contiguous and no bucket is skipped.

Months:

```php
CollectionTrend::make([])
    ->between(Carbon::parse('2022-01-31'), Carbon::parse('2022-04-30'))
    ->perMonth()
    ->count();

// 2022-01, 2022-02, 2022-03, 2022-04
```

Weeks:

```php
CollectionTrend::make([])
    ->between(Carbon::parse('2022-01-02'), Carbon::parse('2022-01-20'))
    ->perWeek()
    ->count();

// 2021-W52, 2022-W01, 2022-W02, 2022-W03
```

Week buckets always start on Monday so they match the ISO week label. A Sunday start lands in the bucket that begins on the previous Monday.

Alignment changes the labels, not the item filter. Both bounds stay exact, so an item before `$start` is excluded even when its bucket appears as a placeholder.

## Week labels

`perWeek()` formats with `GGGG-[W]WW`, which is the ISO week-year plus the week number. 2022-01-02 is `2021-W52`, not `2022-W52`. Use the label as an opaque string; do not parse the year from it as a calendar year.

## Date column errors

A missing or null date from a string column throws an `Error`:

```text
Invalid date column: "created_at". Defined date column did not match any column in the collection item or returned null.
```

A Closure that returns `null` throws the same `Error`, with `Closure` in place of the column name:

```text
Invalid date column: Closure. Defined date column did not match any column in the collection item or returned null.
```

A value that is not a date string, an integer or float timestamp, a `DateTimeInterface`, or a `CarbonInterface` throws:

```text
Invalid date column: Closure. Expected a date string or DateTimeInterface instance, array given.
```

The quoted column name appears when the date comes from a string column. When the column name is missing, PHP emits a warning for the undefined array key or object property before the error. `Error` is not an `Exception`, so `catch (Exception $e)` does not catch it.

## Value typing

Values are normalized to `int`, `float`, or `null` before aggregation:

- `int` and `float` values are used as is.
- Numeric strings such as `"12.5"` are converted to the matching number.
- Booleans become `1` for `true` and `0` for `false`.
- `null`, non-numeric strings, arrays, and objects become `null`.

`sum()` adds `0` for a `null`. `avg()`, `median()`, `min()`, and `max()` ignore `null` values. `count('column')` still counts the item because it counts items in the bucket, not values. A non-numeric string therefore no longer turns into `true` or adds `1`.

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
| Missing buckets | always `0` | `int` filler |
| Database drivers | MySQL, MariaDB, SQLite, PostgreSQL | none, input is already loaded |

A call like `Trend::model(Order::class)->perMonth()->average('total')` becomes:

```php
CollectionTrend::make(Order::query()->get())
    ->between($start, $end)
    ->perMonth()
    ->avg('total');
```

The query now returns every row, so apply the filters and column selection before `get()`.

The package registers no facade alias. Import the class directly:

```php
use JkOster\CollectionTrend\CollectionTrend;
```
