---
type: Guide
title: Usage
description: Every Collection Trend method, its signature, return value, and behavior on empty or malformed data.
resource: src/CollectionTrend.php
tags: [laravel, collections, trends, usage]
timestamp: 2026-12-03T18:00:00+01:00
editLink: true
prev:
  text: Home
  link: /
next:
  text: Examples
  link: /example.html
---

A trend is built from the input collection, a date range, an interval, and one aggregate call. The result is a `Collection` of `CollectionTrendValue` objects, one per interval step.

The examples reuse this dataset:

```php
use Carbon\Carbon;
use JkOster\CollectionTrend\CollectionTrend;

$orders = [
    ['created_at' => '2022-01-02', 'total' => 15, 'status' => 'paid'],
    ['created_at' => '2022-01-03', 'total' => 24, 'status' => 'pending'],
    ['created_at' => '2022-01-05', 'total' => 42, 'status' => 'paid'],
];
```

## Create a trend

```php
public static function make(Collection|array $collection): self
public static function collect(Collection|array $collection): self
public function __construct(Collection|array $collection)
```

`make()` and `collect()` do the same thing: both return a new `CollectionTrend`. An array is wrapped with `collect()` in the constructor. The input type is enforced, so pass `Order::query()->get()` or `collect($rows)`, not an Eloquent builder.

```php
$trend = CollectionTrend::make($orders);
```

## Set the date range

```php
public function between($start, $end): self
```

`between()` is required before an aggregate call. Both bounds are inclusive, and the comparison uses the exact timestamps on the Carbon instances.

```php
$trend = CollectionTrend::make($orders)
    ->between(
        start: Carbon::parse('2022-01-02'),
        end: Carbon::parse('2022-01-05'),
    );
```

The parameters are untyped, but the values are assigned to `CarbonInterface` properties. Pass Carbon instances. A string throws a `TypeError`:

```text
Cannot assign string to property JkOster\CollectionTrend\CollectionTrend::$start of type Carbon\CarbonInterface
```

A date-only string parses to midnight. With `end: Carbon::parse('2022-01-05')`, an item at `2022-01-05 12:00:00` is outside the range. Use `->endOfDay()` when you mean the whole day.

## Choose an interval

```php
public function interval(string $interval): self
public function per(string $interval): self
public function perMinute(): self
public function perHour(): self
public function perDay(): self
public function perWeek(): self
public function perMonth(): self
public function perYear(): self
```

| Method | Interval | `date` format | Example |
| --- | --- | --- | --- |
| `perMinute()` | `minute` | `YYYY-MM-DD HH:mm:00` | `2022-01-02 10:00:00` |
| `perHour()` | `hour` | `YYYY-MM-DD HH:00` | `2022-01-02 10:00` |
| `perDay()` | `day` | `YYYY-MM-DD` | `2022-01-02` |
| `perWeek()` | `week` | `GGGG-[W]WW` | `2021-W52` |
| `perMonth()` | `month` | `YYYY-MM` | `2022-01` |
| `perYear()` | `year` | `YYYY` | `2022` |

`per()` and `interval()` accept the interval name directly:

```php
$trend = CollectionTrend::make($orders)
    ->between(Carbon::parse('2022-01-02'), Carbon::parse('2022-01-05'))
    ->interval('day')
    ->count();
```

Week labels use the ISO week-year, not the calendar year. 2022-01-02 is a Sunday in ISO week 52 of 2021, so the label is `2021-W52`.

An unknown interval throws an `Error` when the aggregate runs:

```text
Invalid interval: decade. Available intervals: "minute", "hour", "day", "week", "month", "year".
```

If you skip the interval, reading the uninitialized property throws an `Error`:

```text
Typed property JkOster\CollectionTrend\CollectionTrend::$interval must not be accessed before initialization
```

The placeholder series steps by adding one interval to `start`. Start week ranges on a Monday and month ranges on the first day, otherwise a partial week or a month can be skipped. See [Limitations](limitations.md#interval-alignment).

## Aggregate

| Method | Signature |
| --- | --- |
| `sum()` | `sum(string\|Closure $column, int $filler = 0): Collection` |
| `avg()` | `avg(string\|Closure $column, int $filler = 0): Collection` |
| `median()` | `median(string\|Closure $column, int $filler = 0): Collection` |
| `min()` | `min(string\|Closure $column, int $filler = 0): Collection` |
| `max()` | `max(string\|Closure $column, int $filler = 0): Collection` |
| `count()` | `count(string\|Closure $column = '*', int $filler = 0): Collection` |
| `aggregate()` | `aggregate(string\|Closure\|null $valueColumn, string\|Closure $aggregate, int $filler = 0): Collection` |

Each shortcut passes the values of one bucket to the matching [Collection method](https://laravel.com/docs/collections#available-methods). `median()` returns the middle value, or the average of the two middle values when the bucket has an even count.

```php
$trend = CollectionTrend::make($orders)
    ->between(Carbon::parse('2022-01-02'), Carbon::parse('2022-01-05'))
    ->perDay()
    ->sum('total');

// 2022-01-02 => 15
// 2022-01-03 => 24
// 2022-01-04 => 0
// 2022-01-05 => 42
```

### Value column

A string reads `$item[$column]` for arrays and `$item->{$column}` for objects. A Closure receives the item and returns the value.

```php
$trend = CollectionTrend::make($orders)
    ->between(Carbon::parse('2022-01-02'), Carbon::parse('2022-01-05'))
    ->perDay()
    ->sum(fn (array $order) => $order['status'] === 'paid' ? $order['total'] : 0);

// 2022-01-02 => 15
// 2022-01-03 => 0
// 2022-01-04 => 0
// 2022-01-05 => 42
```

The value passes through a return type of `int|float|bool|null` under weak typing. Numeric strings are converted, so `'12.5'` becomes `12.5`. A non-numeric string becomes `true`, so `sum()` adds `1` for it. Cast inside the Closure when that matters:

```php
->sum(fn (array $order) => (int) $order['total'])
```

Returning an array or an object from the Closure throws a `TypeError`.

A missing value key raises a PHP warning and produces `null`. `sum()` treats it as `0`, `avg()` skips it, and `count('value')` still counts the item.

### The count exception

`count('*')` counts items and never reads a value column. It calls `aggregate(null, 'count', 0)`.

`count('value')` also counts items. It reads the column because `aggregate()` maps values first, but the count does not care whether a value is `null`.

Both count methods ignore the `$filler` argument and use `0` for empty buckets. `count('*', -1)` still produces `0`. If you need a different filler, call the underlying method:

```php
->aggregate(null, 'count', -1)
```

### Aggregate with a Closure

`aggregate()` accepts a Closure instead of an aggregate name. The Closure receives the bucket values as an `Illuminate\Support\Collection` and returns the aggregate.

```php
$spread = CollectionTrend::make($orders)
    ->between(Carbon::parse('2022-01-02'), Carbon::parse('2022-01-05'))
    ->perDay()
    ->aggregate('total', fn ($values) => $values->max() - $values->min());

// 2022-01-02 => 0
// 2022-01-03 => 0
// 2022-01-04 => 0
// 2022-01-05 => 0
```

Each bucket in this dataset holds one value, so the spread is `0`. An unknown aggregate name passed to `aggregate()` throws `InvalidArgumentException`:

```text
Unsupported aggregate function: mode
```

## Choose the date column

```php
public function dateColumn(string|Closure $column): self
```

The default is `created_at`. A string reads an array key or an object property. A Closure receives the item and returns a date.

```php
$events = [
    ['occurred_on' => '2022-01-02', 'minutes' => 30],
    ['occurred_on' => '2022-01-03', 'minutes' => 45],
    ['occurred_on' => '2022-01-05', 'minutes' => 15],
];

$trend = CollectionTrend::make($events)
    ->dateColumn('occurred_on')
    ->between(Carbon::parse('2022-01-02'), Carbon::parse('2022-01-05'))
    ->perDay()
    ->sum('minutes');
```

A Closure can build a date from several fields:

```php
->dateColumn(fn (array $event) => Carbon::parse($event['day'].' '.$event['time']))
```

The value must be a `CarbonInterface` or something `Carbon::parse()` accepts. An unparseable string throws `Carbon\Exceptions\InvalidFormatException`.

A missing string column raises a PHP warning and then throws an `Error`:

```text
Invalid date column: "created_at". Defined date column did not match any column in the collection item or returned null.
```

A Closure that returns `null` throws a different `Error`:

```text
Object of class Closure could not be converted to string
```

The error message tries to print the Closure, so the intended message is lost. This is a known defect; validate the Closure result yourself if `null` is possible. See [Limitations](limitations.md#date-column-errors).

These are `Error` instances, not `Exception` instances. A `catch (Exception $e)` block does not catch them.

## Empty data and fillers

Every interval step between the bounds produces a point. A step with no items gets the filler, which defaults to `0`.

```php
$trend = CollectionTrend::make([])
    ->between(Carbon::parse('2022-01-02'), Carbon::parse('2022-01-05'))
    ->perDay()
    ->count();

// 2022-01-02 => 0
// 2022-01-03 => 0
// 2022-01-04 => 0
// 2022-01-05 => 0
```

Pass an `int` as the second argument to change the filler:

```php
$trend = CollectionTrend::make($orders)
    ->between(Carbon::parse('2022-01-02'), Carbon::parse('2022-01-05'))
    ->perDay()
    ->sum('total', -1);

// 2022-01-04 => -1
```

The parameter is `int`. A float is coerced with a deprecation notice in PHP 8.1 and newer.

The filler applies only to buckets with no items. A bucket with items but no usable value can still produce `null`, for example `avg()` over only `null` values.

## What a result contains

The return value is an `Illuminate\Support\Collection` of `CollectionTrendValue` objects, sorted by date ascending and reindexed from `0`.

```php
foreach ($trend as $point) {
    $point->date;       // string, formatted for the interval
    $point->aggregate; // mixed
}
```

`toArray()` returns an array of objects, not an array of arrays:

```php
$array = $trend->toArray();
// [CollectionTrendValue, CollectionTrendValue, ...]
```

Map to arrays when you need a serializable shape:

```php
$rows = $trend->map(fn ($point) => [
    'date' => $point->date,
    'value' => $point->aggregate,
])->all();
```

## Filter the collection

The package does not filter items. Use normal Collection methods before creating the trend.

```php
$paid = collect($orders)->where('status', 'paid');

$trend = CollectionTrend::make($paid)
    ->between(Carbon::parse('2022-01-02'), Carbon::parse('2022-01-05'))
    ->perDay()
    ->count();

// 2022-01-02 => 1
// 2022-01-03 => 0
// 2022-01-04 => 0
// 2022-01-05 => 1
```

For database results, put the filter in the query and call `get()`:

```php
$paidOrders = Order::query()->where('status', 'paid')->get();
```

## Edge cases

| Case | Behavior |
| --- | --- |
| Empty collection | One point per interval step, all with the filler. |
| Span shorter than the interval | One point, labelled with the start of the containing bucket. A range from `00:10` to `00:40` with `perHour()` produces `2022-01-02 00:00`. |
| `end` before `start` | No placeholders are generated. Carbon swaps the bounds for filtering, so matching items still appear but gaps are not filled. |
| No `between()` | `Error` when the aggregate reads the uninitialized `$start` property. |
| No interval | `Error` when the aggregate reads the uninitialized `$interval` property. |
| Unknown interval | `Error` with the list of supported names. |
| Unknown aggregate name | `InvalidArgumentException` from `aggregate()`. |
| Unparseable date | `Carbon\Exceptions\InvalidFormatException`. |
| Missing date key | PHP warning, then `Error` with the invalid date column message. |
| Closure date returns `null` | `Error` about converting a Closure to string. |
| Missing value key | PHP warning and `null`; `sum()` uses `0`, `count()` counts the item. |
| Non-numeric value | Converted to `true`; `sum()` adds `1`. Cast explicitly to avoid this. |
| `count()` with a filler | The filler is ignored and `0` is used. |
