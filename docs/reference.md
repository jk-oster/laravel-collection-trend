---
type: Reference
title: API Reference
description: Public classes, methods, properties, return types, and package wiring for Collection Trend.
resource: src/CollectionTrend.php
tags: [laravel, collections, trends, api, reference]
timestamp: 2026-12-03T18:00:00+01:00
editLink: true
prev:
  text: Examples
  link: /example.html
next:
  text: Limitations
  link: /limitations.html
---

# Public API

The package exposes three classes. `CollectionTrend` builds the series, `CollectionTrendValue` is one point, and `ITrend` is the interface `CollectionTrend` implements.

Source files:

- `src/CollectionTrend.php`
- `src/CollectionTrendValue.php`
- `src/ITrend.php`
- `src/CollectionTrendServiceProvider.php`

## CollectionTrend

Namespace: `JkOster\CollectionTrend`

```php
class CollectionTrend implements ITrend
```

### Construction

```php
public function __construct(public Collection|array $collection)
public static function make(Collection|array $collection): self
public static function collect(Collection|array $collection): self
```

`make()` and `collect()` are aliases. An array passed to the constructor is replaced with `collect($array)`. Any other input type fails the type declaration.

### Public properties

| Property | Type | Default | Notes |
| --- | --- | --- | --- |
| `$collection` | `Collection\|array` | none | Promoted constructor property; becomes a `Collection`. |
| `$interval` | `string` | uninitialized | Set by `interval()` or a `per*()` method. |
| `$start` | `CarbonInterface` | uninitialized | Set by `between()`. |
| `$end` | `CarbonInterface` | uninitialized | Set by `between()`. |
| `$dateColumn` | `string\|Closure` | `'created_at'` | Set by `dateColumn()`. |
| `$valueColumn` | `string\|Closure\|null` | uninitialized | Set by `aggregate()` and the aggregate shortcuts. |

### Fluent methods

| Method | Returns | Notes |
| --- | --- | --- |
| `between($start, $end): self` | `CollectionTrend` | Parameters are untyped; the properties require `CarbonInterface`. Bounds are inclusive. |
| `interval(string $interval): self` | `CollectionTrend` | One of `minute`, `hour`, `day`, `week`, `month`, `year`. |
| `per(string $interval): self` | `CollectionTrend` | Alias for `interval()`. |
| `perMinute(): self` | `CollectionTrend` | `interval('minute')`. |
| `perHour(): self` | `CollectionTrend` | `interval('hour')`. |
| `perDay(): self` | `CollectionTrend` | `interval('day')`. |
| `perWeek(): self` | `CollectionTrend` | `interval('week')`. |
| `perMonth(): self` | `CollectionTrend` | `interval('month')`. |
| `perYear(): self` | `CollectionTrend` | `interval('year')`. |
| `dateColumn(string\|Closure $column): self` | `CollectionTrend` | Column name or Closure returning a date. |

### Aggregates

All aggregate methods return `Illuminate\Support\Collection` with `CollectionTrendValue` items.

```php
public function aggregate(
    string|Closure|null $valueColumn,
    string|Closure $aggregate,
    int $filler = 0,
): Collection

public function sum(string|Closure $column, int $filler = 0): Collection
public function avg(string|Closure $column, int $filler = 0): Collection
public function median(string|Closure $column, int $filler = 0): Collection
public function min(string|Closure $column, int $filler = 0): Collection
public function max(string|Closure $column, int $filler = 0): Collection
public function count(string|Closure $column = '*', int $filler = 0): Collection
```

`aggregate()` accepts the aggregate name `sum`, `count`, `median`, `avg`, `min`, or `max`, or a Closure that receives the bucket values as a `Collection`. An unknown name throws `InvalidArgumentException`.

Every aggregate, including `count()`, uses `$filler` for buckets with no items. See [Usage](usage.md#counting).

### Period and mapping helpers

```php
public function getDatePeriod(): Collection
public function mapValuesToDates(Collection $values, int $filler = 0): Collection
```

`getDatePeriod()` returns the `CarbonPeriod` steps from the start of the bucket containing `$start` to `$end` as a `Collection` of Carbon instances. Bucket starts are aligned to the interval boundary, so the steps are contiguous.

`mapValuesToDates()` turns a collection of aggregates keyed by formatted date into the final sorted series, merging placeholders with `$filler`. It is public for advanced use and is called by `aggregate()`.

## CollectionTrendValue

Namespace: `JkOster\CollectionTrend`

```php
class CollectionTrendValue
{
    public function __construct(
        public string $date,
        public mixed $aggregate,
    ) {}
}
```

| Property | Type | Meaning |
| --- | --- | --- |
| `$date` | `string` | Bucket label, formatted for the interval. |
| `$aggregate` | `mixed` | Result of the aggregate for that bucket. |

The class has no methods. `toArray()` on the result collection returns these objects, not arrays.

## ITrend

Namespace: `JkOster\CollectionTrend`

```php
interface ITrend
{
    public function between($start, $end): self;
    public function interval(string $interval): self;
    public function perMinute(): self;
    public function perHour(): self;
    public function perDay(): self;
    public function perWeek(): self;
    public function perMonth(): self;
    public function perYear(): self;
    public function dateColumn(string $column): self;
    public function mapValuesToDates(Collection $values): Collection;
    public function aggregate(string $valueColumn, string $aggregate): Collection;
    public function sum(string $column): Collection;
    public function count(string $column = '*'): Collection;
    public function median(string $column): Collection;
    public function avg(string $column): Collection;
    public function min(string $column): Collection;
    public function max(string $column): Collection;
}
```

The interface is narrower than the implementation:

- `dateColumn()` is declared with `string`, while the class also accepts a `Closure`.
- `aggregate()` is declared with two `string` parameters and no filler, while the class accepts `string|Closure|null`, a `Closure` aggregate, and an `int` filler.
- The interface has no filler parameters on the aggregate methods.
- `make()`, `collect()`, `per()`, and `getDatePeriod()` are not declared.

Type-hint against `CollectionTrend` when you use Closures or fillers. A class that implements `ITrend` directly must still satisfy the interface's narrower declarations.

## Package wiring

`JkOster\CollectionTrend\CollectionTrendServiceProvider` extends `Spatie\LaravelPackageTools\PackageServiceProvider` and registers the package name `laravel-collection-trend`. The calls for a config file, views, migration, and command are commented out.

`composer.json` registers the provider under `extra.laravel.providers` and no facade alias. The class is used directly, not through a facade.

`config/collection-trend.php` returns an empty array. The provider does not publish it, so the package has no configuration keys and no defaults to override.

The `database/migrations/create_collection_trend_table.php.stub`, `database/factories/ModelFactory.php`, and `resources/views/.gitkeep` files are package scaffolding. Nothing registers them, and the package needs no table or view.

## Errors

| Type | Raised by |
| --- | --- |
| `Error` | Missing or null date column, invalid interval, uninitialized `$start`, `$end`, or `$interval`. |
| `InvalidArgumentException` | Unknown aggregate name passed to `aggregate()`. |
| `Carbon\Exceptions\InvalidFormatException` | A date value that `Carbon::parse()` cannot read. |
| `TypeError` | A string passed to `between()`. |

`Error` does not extend `Exception`, so `catch (Exception $e)` misses it.
