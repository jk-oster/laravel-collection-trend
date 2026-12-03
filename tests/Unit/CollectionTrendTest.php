<?php

namespace JkOster\CollectionTrend\Tests;

use Error;
use Illuminate\Support\Carbon;
use JkOster\CollectionTrend\CollectionTrend;
use JkOster\CollectionTrend\CollectionTrendValue;
use PHPUnit\Framework\TestCase;

class CollectionTrendTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_that_true_is_true(): void
    {
        $this->assertTrue(true);
    }

    public static array $collection = [
        ['created_at' => '2022-01-01', 'value' => 1],
        ['created_at' => '2022-01-01', 'value' => 2],
        ['created_at' => '2022-01-01', 'value' => 3],

        ['created_at' => '2022-01-02', 'value' => 4],
        ['created_at' => '2022-01-02', 'value' => 5],
        ['created_at' => '2022-01-02', 'value' => 6],

        ['created_at' => '2022-01-03', 'value' => 7],
        ['created_at' => '2022-01-03', 'value' => 8],
        ['created_at' => '2022-01-03', 'value' => 9],

        // ['created_at' => '2022-01-04', 'value' => 10],
        // ['created_at' => '2022-01-04', 'value' => 11],
        // ['created_at' => '2022-01-04', 'value' => 12],

        ['created_at' => '2022-01-05', 'value' => 13],
        ['created_at' => '2022-01-05', 'value' => 14],
        ['created_at' => '2022-01-05', 'value' => 15],

        ['created_at' => '2022-01-06', 'value' => 16],
        ['created_at' => '2022-01-06', 'value' => 17],
        ['created_at' => '2022-01-06', 'value' => 18],
    ];

    public function test_collection_trend_sum(): void
    {
        $trend = CollectionTrend::make(self::$collection)
            ->between(
                start: Carbon::parse('2022-01-02'),
                end: Carbon::parse('2022-01-05'),
            )
            ->perDay()
            ->sum('value')
            ->toArray();

        $this->assertEquals([
            new CollectionTrendValue(
                date: '2022-01-02',
                aggregate: 15,
            ),
            new CollectionTrendValue(
                date: '2022-01-03',
                aggregate: 24,
            ),
            new CollectionTrendValue(
                date: '2022-01-04',
                aggregate: 0,
            ),
            new CollectionTrendValue(
                date: '2022-01-05',
                aggregate: 42,
            ),
        ], $trend);
    }

    public function test_collection_trend_count(): void
    {
        $trend = CollectionTrend::make(self::$collection)
            ->between(
                start: Carbon::parse('2022-01-02'),
                end: Carbon::parse('2022-01-05'),
            )
            ->perDay()
            ->count()
            ->toArray();

        $this->assertEquals([
            new CollectionTrendValue(
                date: '2022-01-02',
                aggregate: 3,
            ),
            new CollectionTrendValue(
                date: '2022-01-03',
                aggregate: 3,
            ),
            new CollectionTrendValue(
                date: '2022-01-04',
                aggregate: 0,
            ),
            new CollectionTrendValue(
                date: '2022-01-05',
                aggregate: 3,
            ),
        ], $trend);
    }

    public function test_collection_trend_median(): void
    {
        $trend = CollectionTrend::make(self::$collection)
            ->between(
                start: Carbon::parse('2022-01-02'),
                end: Carbon::parse('2022-01-05'),
            )
            ->perDay()
            ->median('value')
            ->toArray();

        $this->assertEquals([
            new CollectionTrendValue(
                date: '2022-01-02',
                aggregate: 5,
            ),
            new CollectionTrendValue(
                date: '2022-01-03',
                aggregate: 8,
            ),
            new CollectionTrendValue(
                date: '2022-01-04',
                aggregate: 0,
            ),
            new CollectionTrendValue(
                date: '2022-01-05',
                aggregate: 14,
            ),
        ], $trend);
    }

    public function test_collection_trend_max(): void
    {
        $trend = CollectionTrend::make(self::$collection)
            ->between(
                start: Carbon::parse('2022-01-02'),
                end: Carbon::parse('2022-01-05'),
            )
            ->perDay()
            ->max('value')
            ->toArray();

        $this->assertEquals([
            new CollectionTrendValue(
                date: '2022-01-02',
                aggregate: 6,
            ),
            new CollectionTrendValue(
                date: '2022-01-03',
                aggregate: 9,
            ),
            new CollectionTrendValue(
                date: '2022-01-04',
                aggregate: 0,
            ),
            new CollectionTrendValue(
                date: '2022-01-05',
                aggregate: 15,
            ),
        ], $trend);
    }

    public function test_collection_trend_min(): void
    {
        $trend = CollectionTrend::make(self::$collection)
            ->between(
                start: Carbon::parse('2022-01-02'),
                end: Carbon::parse('2022-01-05'),
            )
            ->perDay()
            ->min('value')
            ->toArray();

        $this->assertEquals([
            new CollectionTrendValue(
                date: '2022-01-02',
                aggregate: 4,
            ),
            new CollectionTrendValue(
                date: '2022-01-03',
                aggregate: 7,
            ),
            new CollectionTrendValue(
                date: '2022-01-04',
                aggregate: 0,
            ),
            new CollectionTrendValue(
                date: '2022-01-05',
                aggregate: 13,
            ),
        ], $trend);
    }

    public function test_collection_trend_avg(): void
    {
        $trend = CollectionTrend::make(self::$collection)
            ->between(
                start: Carbon::parse('2022-01-02'),
                end: Carbon::parse('2022-01-05'),
            )
            ->perDay()
            ->avg('value')
            ->toArray();

        $this->assertEquals([
            new CollectionTrendValue(
                date: '2022-01-02',
                aggregate: 5,
            ),
            new CollectionTrendValue(
                date: '2022-01-03',
                aggregate: 8,
            ),
            new CollectionTrendValue(
                date: '2022-01-04',
                aggregate: 0,
            ),
            new CollectionTrendValue(
                date: '2022-01-05',
                aggregate: 14,
            ),
        ], $trend);
    }

    public function test_collection_trend_per_week(): void
    {
        $trend = CollectionTrend::make(self::$collection)
            ->between(
                start: Carbon::parse('2022-01-02'),
                end: Carbon::parse('2022-01-05'),
            )
            ->perWeek()
            ->count()
            ->toArray();

        $this->assertEquals([
            new CollectionTrendValue(
                date: '2021-W52',
                aggregate: 3,
            ),
            new CollectionTrendValue(
                date: '2022-W01',
                aggregate: 6,
            ),
        ], $trend);
    }

    public function test_collection_trend_per_hour(): void
    {
        $collection = collect([
            ['created_at' => '2022-01-02 00:00:00', 'value' => 1],

            ['created_at' => '2022-01-02 00:10:00', 'value' => 1],
            ['created_at' => '2022-01-02 00:20:00', 'value' => 1],
            ['created_at' => '2022-01-02 00:30:00', 'value' => 1],
            ['created_at' => '2022-01-02 00:40:00', 'value' => 1],

            ['created_at' => '2022-01-02 00:50:00', 'value' => 1],
        ]);
        $trend = CollectionTrend::make($collection)
            ->between(
                start: Carbon::parse('2022-01-02 00:10:00'),
                end: Carbon::parse('2022-01-02 00:40:00'),
            )
            ->perHour()
            ->count()
            ->toArray();

        $this->assertEquals([
            new CollectionTrendValue(
                date: '2022-01-02 00:00',
                aggregate: 4,
            ),
        ], $trend);
    }

    public function test_collection_trend_per_month(): void
    {
        $trend = CollectionTrend::make(self::$collection)
            ->between(
                start: Carbon::parse('2022-01-02'),
                end: Carbon::parse('2022-01-05'),
            )
            ->perMonth()
            ->count()
            ->toArray();

        $this->assertEquals([
            new CollectionTrendValue(
                date: '2022-01',
                aggregate: 9,
            ),
        ], $trend);
    }

    public function test_collection_trend_per_year(): void
    {
        $trend = CollectionTrend::make(self::$collection)
            ->between(
                start: Carbon::parse('2022-01-02'),
                end: Carbon::parse('2022-01-05'),
            )
            ->perYear()
            ->count('value')
            ->toArray();

        $this->assertEquals([
            new CollectionTrendValue(
                date: '2022',
                aggregate: 9,
            ),
        ], $trend);
    }

    public function test_collection_trend_placeholders(): void
    {
        $trend = CollectionTrend::make([])
            ->between(
                start: Carbon::parse('2022-01-02'),
                end: Carbon::parse('2022-01-05'),
            )
            ->perDay()
            ->count()
            ->toArray();

        $this->assertEquals([
            new CollectionTrendValue(
                date: '2022-01-02',
                aggregate: 0,
            ),
            new CollectionTrendValue(
                date: '2022-01-03',
                aggregate: 0,
            ),
            new CollectionTrendValue(
                date: '2022-01-04',
                aggregate: 0,
            ),
            new CollectionTrendValue(
                date: '2022-01-05',
                aggregate: 0,
            ),
        ], $trend);
    }

    public function test_unsupported_aggregate_throws_invalid_argument_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported aggregate function: bogus');

        CollectionTrend::make(self::$collection)
            ->between(
                start: Carbon::parse('2022-01-02'),
                end: Carbon::parse('2022-01-05'),
            )
            ->perDay()
            ->aggregate('value', 'bogus');
    }

    public function test_collection_trend_date_column_closure(): void
    {
        $trend = CollectionTrend::make(self::$collection)
            ->between(
                start: Carbon::parse('2022-01-02'),
                end: Carbon::parse('2022-01-05'),
            )
            ->dateColumn(fn ($item) => $item['created_at'])
            ->perDay()
            ->count()
            ->toArray();

        $this->assertEquals([
            new CollectionTrendValue(
                date: '2022-01-02',
                aggregate: 3,
            ),
            new CollectionTrendValue(
                date: '2022-01-03',
                aggregate: 3,
            ),
            new CollectionTrendValue(
                date: '2022-01-04',
                aggregate: 0,
            ),
            new CollectionTrendValue(
                date: '2022-01-05',
                aggregate: 3,
            ),
        ], $trend);
    }

    public function test_count_with_wildcard_uses_the_custom_filler(): void
    {
        $trend = CollectionTrend::make(self::$collection)
            ->between(
                start: Carbon::parse('2022-01-02'),
                end: Carbon::parse('2022-01-05'),
            )
            ->perDay()
            ->count('*', -1)
            ->toArray();

        $this->assertEquals([
            new CollectionTrendValue(date: '2022-01-02', aggregate: 3),
            new CollectionTrendValue(date: '2022-01-03', aggregate: 3),
            new CollectionTrendValue(date: '2022-01-04', aggregate: -1),
            new CollectionTrendValue(date: '2022-01-05', aggregate: 3),
        ], $trend);
    }

    public function test_count_with_a_column_uses_the_custom_filler(): void
    {
        $trend = CollectionTrend::make(self::$collection)
            ->between(
                start: Carbon::parse('2022-01-02'),
                end: Carbon::parse('2022-01-05'),
            )
            ->perDay()
            ->count('value', -1)
            ->toArray();

        $this->assertEquals([
            new CollectionTrendValue(date: '2022-01-02', aggregate: 3),
            new CollectionTrendValue(date: '2022-01-03', aggregate: 3),
            new CollectionTrendValue(date: '2022-01-04', aggregate: -1),
            new CollectionTrendValue(date: '2022-01-05', aggregate: 3),
        ], $trend);
    }

    public function test_monthly_buckets_stay_contiguous_when_the_range_starts_mid_month(): void
    {
        $trend = CollectionTrend::make([])
            ->between(
                start: Carbon::parse('2022-01-31'),
                end: Carbon::parse('2022-04-30'),
            )
            ->perMonth()
            ->count()
            ->toArray();

        $this->assertEquals([
            new CollectionTrendValue(date: '2022-01', aggregate: 0),
            new CollectionTrendValue(date: '2022-02', aggregate: 0),
            new CollectionTrendValue(date: '2022-03', aggregate: 0),
            new CollectionTrendValue(date: '2022-04', aggregate: 0),
        ], $trend);
    }

    public function test_weekly_buckets_include_the_partial_iso_week_at_the_end_of_a_sunday_start_range(): void
    {
        $trend = CollectionTrend::make([])
            ->between(
                start: Carbon::parse('2022-01-02'),
                end: Carbon::parse('2022-01-20'),
            )
            ->perWeek()
            ->count()
            ->toArray();

        $this->assertEquals([
            new CollectionTrendValue(date: '2021-W52', aggregate: 0),
            new CollectionTrendValue(date: '2022-W01', aggregate: 0),
            new CollectionTrendValue(date: '2022-W02', aggregate: 0),
            new CollectionTrendValue(date: '2022-W03', aggregate: 0),
        ], $trend);
    }

    public function test_a_range_with_an_end_before_the_start_has_no_placeholders(): void
    {
        $trend = CollectionTrend::make(self::$collection)
            ->between(
                start: Carbon::parse('2022-01-05'),
                end: Carbon::parse('2022-01-02'),
            )
            ->perDay()
            ->count()
            ->toArray();

        $this->assertEquals([
            new CollectionTrendValue(date: '2022-01-02', aggregate: 3),
            new CollectionTrendValue(date: '2022-01-03', aggregate: 3),
            new CollectionTrendValue(date: '2022-01-05', aggregate: 3),
        ], $trend);
    }

    public function test_value_column_normalizes_strings_null_and_booleans(): void
    {
        $collection = [
            ['created_at' => '2022-01-02', 'value' => '12.5'],
            ['created_at' => '2022-01-02', 'value' => 'not-a-number'],
            ['created_at' => '2022-01-02', 'value' => true],
            ['created_at' => '2022-01-02', 'value' => false],
            ['created_at' => '2022-01-02', 'value' => null],
        ];

        $trend = CollectionTrend::make($collection)
            ->between(
                start: Carbon::parse('2022-01-02'),
                end: Carbon::parse('2022-01-02'),
            )
            ->perDay()
            ->sum('value')
            ->toArray();

        $this->assertSame(13.5, $trend[0]->aggregate);
    }

    public function test_value_closure_normalizes_strings_null_and_booleans(): void
    {
        $collection = [
            ['created_at' => '2022-01-02', 'value' => '12.5'],
            ['created_at' => '2022-01-02', 'value' => 'not-a-number'],
            ['created_at' => '2022-01-02', 'value' => true],
            ['created_at' => '2022-01-02', 'value' => false],
            ['created_at' => '2022-01-02', 'value' => null],
        ];

        $trend = CollectionTrend::make($collection)
            ->between(
                start: Carbon::parse('2022-01-02'),
                end: Carbon::parse('2022-01-02'),
            )
            ->perDay()
            ->sum(fn (array $item) => $item['value'])
            ->toArray();

        $this->assertSame(13.5, $trend[0]->aggregate);
    }

    public function test_date_column_closure_returning_null_throws_the_invalid_date_column_error(): void
    {
        $this->expectException(Error::class);
        $this->expectExceptionMessage('Invalid date column: Closure. Defined date column did not match any column in the collection item or returned null.');

        CollectionTrend::make(self::$collection)
            ->between(
                start: Carbon::parse('2022-01-02'),
                end: Carbon::parse('2022-01-05'),
            )
            ->dateColumn(fn (array $item) => null)
            ->perDay()
            ->count();
    }

    public function test_date_column_closure_returning_a_non_date_value_throws_the_invalid_date_column_error(): void
    {
        $this->expectException(Error::class);
        $this->expectExceptionMessage('Invalid date column: Closure. Expected a date string or DateTimeInterface instance, array given.');

        CollectionTrend::make(self::$collection)
            ->between(
                start: Carbon::parse('2022-01-02'),
                end: Carbon::parse('2022-01-05'),
            )
            ->dateColumn(fn (array $item) => ['2022-01-02'])
            ->perDay()
            ->count();
    }

    public function test_collection_trend_value_column_closure(): void
    {
        $trend = CollectionTrend::make(self::$collection)
            ->between(
                start: Carbon::parse('2022-01-02'),
                end: Carbon::parse('2022-01-05'),
            )
            ->perDay()
            ->count(fn ($item) => $item['value'])
            ->toArray();

        $this->assertEquals([
            new CollectionTrendValue(
                date: '2022-01-02',
                aggregate: 3,
            ),
            new CollectionTrendValue(
                date: '2022-01-03',
                aggregate: 3,
            ),
            new CollectionTrendValue(
                date: '2022-01-04',
                aggregate: 0,
            ),
            new CollectionTrendValue(
                date: '2022-01-05',
                aggregate: 3,
            ),
        ], $trend);
    }
}
