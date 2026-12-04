---
type: Guide
title: Collection Trend for laravel
description: Generate trends from laravel collections and turn them into chart labels and values.
resource: src/CollectionTrend.php
tags: [laravel, collections, trends, charts]
timestamp: 2026-12-03T18:00:00+01:00
home: true
heroText: Collection Trend for laravel
tagline: One dated point per interval, with missing buckets filled.
footer: "Made with ❤️ by <a href='https://jakobosterberger.com'>Jakob Osterberger</a> © 2024. All Rights Reserved."
footerHtml: true
actions:
  - text: Get Started
    link: "/#installation"
    type: primary
  - text: Usage Guide
    link: "/usage.html"
    type: secondary
features:
  - title: Collections first
    details: Accepts arrays and Collection instances, including models you have already loaded. No database connection is required.
  - title: Gaps filled
    details: Returns one point per interval, including intervals with no data. The default filler is 0.
  - title: Columns or Closures
    details: Reads the date and the value from a column name or from a Closure when the data needs mapping first.
next:
  text: Usage Guide
  link: /usage.html
---

## Why

A chart needs a fixed grid of dates. A collection usually has gaps, and grouping it by hand takes the same few steps every time. This package builds that grid, groups the items into it, and fills the empty buckets.

It follows the API of [flowframe/laravel-trend](https://github.com/Flowframe/laravel-trend) where the two overlap, but it operates on a collection instead of an Eloquent builder.

## Requirements

- PHP `^8.3` (8.3 or newer)
- laravel 13 (`illuminate/contracts` and `illuminate/support`)
- Composer 2

The PHP and laravel constraints match `composer.json`. The test workflow runs PHP 8.3 and 8.4 against laravel 13.

## Installation

```bash
composer require jk-oster/laravel-collection-trend
```

Package discovery registers `JkOster\CollectionTrend\CollectionTrendServiceProvider`. There is no config file to publish and no migration to run.

## Quick Start

```php
use App\Models\Order;
use JkOster\CollectionTrend\CollectionTrend;

$trend = CollectionTrend::make(Order::query()->get())
    ->between(
        start: now()->subMonths(11)->startOfMonth(),
        end: now()->endOfMonth(),
    )
    ->perMonth()
    ->count();
```

`$trend` is an `Illuminate\Support\Collection` with one `CollectionTrendValue` per month, including months without orders. Each value has a string `date` and an `aggregate`.

## Next steps

- [Usage](usage.md) covers every method and edge case.
- [Examples](example.md) turns a trend into JSON or a Blade table.
- [Reference](reference.md) lists the public API.
- [Limitations](limitations.md) covers collection input, memory, date parsing, and the differences from flowframe/laravel-trend.

## Compatibility

The method names overlap, but this is not a drop-in replacement. The start methods are `make()` and `collect()` instead of `model()` and `query()`, and `average()` is called `avg()`. The [limitations page](limitations.md) lists the rest.

## License

The MIT License (MIT). See [LICENSE.md](https://github.com/jk-oster/laravel-collection-trend/blob/main/LICENSE.md).

## Credits

Thanks to the creators of [flowframe/laravel-trend](https://github.com/Flowframe/laravel-trend) for the API this package follows.

- [Jakob Osterberger](https://github.com/jk-oster)
- [All Contributors](https://github.com/jk-oster/laravel-collection-trend/contributors)
