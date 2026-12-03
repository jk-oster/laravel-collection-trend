---
type: Guide
title: Examples
description: Runnable examples that turn a trend into JSON for a chart, a Blade table, and Closure-based values.
resource: src/CollectionTrend.php
tags: [laravel, collections, trends, examples, blade]
timestamp: 2026-12-03T18:00:00+01:00
editLink: true
prev:
  text: Usage
  link: /usage.html
next:
  text: Reference
  link: /reference.html
---

The examples use a four-day order list so the output can be checked by hand. The same data appears in the package tests.

## Return JSON for a chart

This invokable controller returns labels and values. Pass them to any chart library; the package does not depend on one.

```php
<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use JkOster\CollectionTrend\CollectionTrend;

class OrderTrendController
{
    public function __invoke(): JsonResponse
    {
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

        return response()->json([
            'labels' => $trend->map(fn ($point) => $point->date)->all(),
            'values' => $trend->map(fn ($point) => $point->aggregate)->all(),
        ]);
    }
}
```

Register the route in `routes/web.php`:

```php
use App\Http\Controllers\OrderTrendController;
use Illuminate\Support\Facades\Route;

Route::get('/orders/trend', OrderTrendController::class);
```

A request to `/orders/trend` returns:

```json
{
    "labels": ["2022-01-02", "2022-01-03", "2022-01-04", "2022-01-05"],
    "values": [15, 24, 0, 42]
}
```

The `0` for 2022-01-04 is the filler for a day without orders.

## Render a Blade table

The controller passes the trend collection to a view. The query returns a collection, which is the input type the package accepts.

```php
<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\View\View;
use JkOster\CollectionTrend\CollectionTrend;

class OrderTableController
{
    public function __invoke(): View
    {
        $trend = CollectionTrend::make(Order::query()->get())
            ->between(
                start: now()->subDays(6)->startOfDay(),
                end: now()->endOfDay(),
            )
            ->perDay()
            ->count();

        return view('orders.trend', ['trend' => $trend]);
    }
}
```

The view at `resources/views/orders/trend.blade.php` renders seven rows, including days with no orders:

```html
<table>
    <thead>
        <tr>
            <th>Day</th>
            <th>Orders</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($trend as $point)
            <tr>
                <td>{{ $point->date }}</td>
                <td>{{ $point->aggregate }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
```

## Map values with a Closure

A Closure can turn a non-numeric field into a number before aggregation. Each bucket holds the values of the matching items, and `sum()` adds the returned numbers.

```php
use Carbon\Carbon;
use JkOster\CollectionTrend\CollectionTrend;

$orders = [
    ['created_at' => '2022-01-02', 'size' => 'M'],
    ['created_at' => '2022-01-02', 'size' => 'L'],
    ['created_at' => '2022-01-05', 'size' => 'S'],
];

$trend = CollectionTrend::make($orders)
    ->between(
        start: Carbon::parse('2022-01-02'),
        end: Carbon::parse('2022-01-05'),
    )
    ->perDay()
    ->sum(fn (array $order) => match ($order['size']) {
        'S' => 1,
        'M' => 2,
        'L' => 3,
    });

// 2022-01-02 => 5
// 2022-01-03 => 0
// 2022-01-04 => 0
// 2022-01-05 => 1
```

## Use a custom date column and week buckets

A string date column works for arrays and objects. This example groups the minutes per ISO week.

```php
use Carbon\Carbon;
use JkOster\CollectionTrend\CollectionTrend;

$events = [
    ['occurred_on' => '2022-01-02', 'minutes' => 30],
    ['occurred_on' => '2022-01-03', 'minutes' => 45],
    ['occurred_on' => '2022-01-05', 'minutes' => 15],
];

$trend = CollectionTrend::make($events)
    ->dateColumn('occurred_on')
    ->between(
        start: Carbon::parse('2022-01-02'),
        end: Carbon::parse('2022-01-05'),
    )
    ->perWeek()
    ->sum('minutes');

// 2021-W52 => 30
// 2022-W01 => 60
```

2022-01-02 is a Sunday in ISO week 52 of 2021. The other two events fall in week 1 of 2022.
