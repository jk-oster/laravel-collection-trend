# Collection Trend for laravel

[![Latest Version on Packagist](https://img.shields.io/packagist/v/jk-oster/laravel-collection-trend.svg?style=flat-square)](https://packagist.org/packages/jk-oster/laravel-collection-trend)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/jk-oster/laravel-collection-trend/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/jk-oster/laravel-collection-trend/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://img.shields.io/github/actions/workflow/status/jk-oster/laravel-collection-trend/fix-php-code-style-issues.yml?branch=main&label=code%20style&style=flat-square)](https://github.com/jk-oster/laravel-collection-trend/actions?query=workflow%3A"Fix+PHP+code+style+issues"+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/jk-oster/laravel-collection-trend.svg?style=flat-square)](https://packagist.org/packages/jk-oster/laravel-collection-trend)

Collection Trend turns a laravel collection into a dated series with one point per interval. Missing buckets are filled, so the result can feed a chart or a report without extra cleanup. It works on arrays and `Collection` instances, including query results you have already loaded.

## Requirements

The constraints from `composer.json`:

- PHP `^8` (8.0 or newer)
- `illuminate/contracts` `^10.0` or `^11.0`
- `illuminate/support` `^10` or `^11`
- `spatie/laravel-package-tools` `^1.16`

Install with Composer 2.

The test workflow covers PHP 8.2 and 8.3 with laravel 10 and 11.

## Installation

```bash
composer require jk-oster/laravel-collection-trend
```

laravel discovers the service provider through the `extra.laravel.providers` entry in `composer.json`. There is no configuration file to publish and no migration to run.

## Quick Start

```php
use Carbon\Carbon;
use JkOster\CollectionTrend\CollectionTrend;

$orders = [
    ['created_at' => '2022-01-02', 'total' => 15],
    ['created_at' => '2022-01-03', 'total' => 24],
    ['created_at' => '2022-01-05', 'total' => 42],
];

$trend = CollectionTrend::make($orders)
    ->between(
        start: Carbon::parse('2022-01-02'),
        end: Carbon::parse('2022-01-05'),
    )
    ->perDay()
    ->sum('total');

$trend->map(fn ($point) => [$point->date, $point->aggregate])->all();

// [
//     ['2022-01-02', 15],
//     ['2022-01-03', 24],
//     ['2022-01-04', 0],
//     ['2022-01-05', 42],
// ]
```

There is no order on 2022-01-04, so the series contains `0` for that day. Every result is a `JkOster\CollectionTrend\CollectionTrendValue` with a string `date` and an `aggregate` value.

## Features

- Start from an array or a `Collection` with `make()` or `collect()`.
- Set inclusive bounds with `between()` and a Carbon instance for each side.
- Group by minute, hour, day, week, month, or year with `perMinute()`, `perHour()`, `perDay()`, `perWeek()`, `perMonth()`, `perYear()`, or `interval('day')`.
- Aggregate with `sum()`, `count()`, `median()`, `avg()`, `min()`, `max()`, or `aggregate()` with a Closure.
- Read the date from a column or a Closure via `dateColumn()`.
- Read the value from a column or a Closure passed to the aggregate method.
- Fill gaps with `0` or with an `int` passed as the second aggregate argument.
- Filter the collection with normal [Collection methods](https://laravel.com/docs/collections#available-methods) before creating the trend.

## Compatibility with flowframe/laravel-trend

The method names overlap, but this package is not a drop-in replacement.

| Area | flowframe/laravel-trend | This package |
| --- | --- | --- |
| Start | `Trend::model()` or `Trend::query()` | `CollectionTrend::make()` or `::collect()` |
| Input | Eloquent builder | array or `Collection` |
| Average | `average('column')` | `avg('column')` |
| Median | not provided | `median('column')` |
| Week label | `Y-W`, for example `2022-52` | ISO week-year, for example `2021-W52` |
| Value source | column name | column name or `Closure` |
| Date source | column name | column name or `Closure` |
| Missing buckets | always `0` | configurable `int` filler, except `count()` |

The full list of differences is in [Limitations](docs/limitations.md).

## Documentation

- [Usage guide](docs/usage.md)
- [Examples](docs/example.md)
- [API reference](docs/reference.md)
- [Limitations](docs/limitations.md)
- Hosted docs: https://jk-oster.github.io/laravel-collection-trend/

## Testing

```bash
composer test      # Pest test suite
composer analyse   # PHPStan
composer format    # Pint
```

## License

The MIT License (MIT). See [LICENSE.md](LICENSE.md).

## Credits

Thanks to the creators of [flowframe/laravel-trend](https://github.com/Flowframe/laravel-trend) for the API this package follows.

- [Jakob Osterberger](https://github.com/jk-oster)
- [All Contributors](https://github.com/jk-oster/laravel-collection-trend/contributors)
