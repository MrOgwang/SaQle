<?php

declare(strict_types=1);

namespace SaQle\Commons;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use DateInterval;
use DatePeriod;
use InvalidArgumentException;
use Throwable;

final class Date {

     private const DEFAULT_FORMAT = 'Y-m-d';
     private const DEFAULT_TIME_FORMAT = 'h:i:s a';
     private const DATETIME_FORMAT = 'Y-m-d H:i:s';

     private function __construct() {}

    /**
     * Get the application's timezone.
     */
    public static function timezone(): DateTimeZone {

        $timezone = config('app.timezone') ?: 'UTC';

        try {
            return new DateTimeZone($timezone);
        } catch (Throwable $e) {
            throw new InvalidArgumentException(
                "Invalid application timezone: {$timezone}",
                previous: $e
            );
        }
    }

    /**
     * Get the application's configured date format.
     */
    public static function date_format(): string {
        return config('app.system.date_format') ?: self::DEFAULT_FORMAT;
    }

    /**
     * Get the current date/time as an immutable object.
     *
     * Accepts:
     * - null: current date/time
     * - string: date string
     * - integer: Unix timestamp
     * - DateTimeInterface: existing date object
     */
    public static function parse(
        DateTimeInterface|string|int|null $date = null,
        ?string $format = null,
        ?string $timezone = null
    ): DateTimeImmutable {

        $tz = $timezone
            ? new DateTimeZone($timezone)
            : self::timezone();

        if ($date instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($date)
                ->setTimezone($tz);
        }

        if (is_int($date)) {
            return (new DateTimeImmutable('@' . $date))
                ->setTimezone($tz);
        }

        if ($date === null || $date === '') {
            return new DateTimeImmutable('now', $tz);
        }

        if ($format !== null) {

            $result = DateTimeImmutable::createFromFormat(
                '!' . $format,
                $date,
                $tz
            );

            $errors = DateTimeImmutable::getLastErrors();

            if (
                $result === false ||
                ($errors !== false && (
                    $errors['warning_count'] > 0 ||
                    $errors['error_count'] > 0
                ))
            ) {
                throw new InvalidArgumentException(
                    "Invalid date '{$date}' for format '{$format}'."
                );
            }

            return $result;
        }

        try {
            return new DateTimeImmutable($date, $tz);
        } catch (Throwable $e) {
            throw new InvalidArgumentException(
                "Unable to parse date: {$date}",
                previous: $e
            );
        }
    }

    /**
     * Get the current date/time.
     */
    public static function now(): DateTimeImmutable {
        return new DateTimeImmutable('now', self::timezone());
    }

    /**
     * Get today's date at midnight.
     */
    public static function today(): DateTimeImmutable {
        return self::now()->setTime(0, 0, 0);
    }

    /**
     * Get tomorrow.
     */
    public static function tomorrow(): DateTimeImmutable {
        return self::today()->modify('+1 day');
    }

    /**
     * Get yesterday.
     */
    public static function yesterday(): DateTimeImmutable {
        return self::today()->modify('-1 day');
    }

    /**
     * Current date as a formatted string.
     */
    public static function current_date(
        ?string $format = null
    ): string {
        return self::now()->format($format ?? self::date_format());
    }

    /**
     * Current time as a formatted string.
     */
    public static function current_time(
        ?string $format = null
    ): string {
        return self::now()->format($format ?? self::DEFAULT_TIME_FORMAT);
    }

    /**
     * Current date and time as a formatted string.
     */
    public static function current_datetime(
        ?string $format = null
    ): string {
        return self::now()->format($format ?? self::DATETIME_FORMAT);
    }

    /**
     * Format any supported date input.
     */
    public static function format(
        DateTimeInterface|string|int|null $date = null,
        ?string $format = null
    ): string {

        return self::parse($date)->format(
            $format ?? self::date_format()
        );
    }

    /**
     * Compatibility wrapper for the old format_date().
     */
    public static function format_date(
        DateTimeInterface|string|int|null $date = null,
        ?string $format = null
    ): string {
        return self::format(
            $date,
            $format ?? config('app.date_added_format') ?? self::date_format()
        );
    }

    /**
     * Convert a date from one format to another.
     */
    public static function convert_date_2_format(
        string $date,
        string $format,
        string $new_format = ''
    ): string {

        return self::parse($date, $format)->format(
            $new_format ?: self::date_format()
        );
    }

    /**
     * Format date and time together.
     */
    public static function format_datetime(
        DateTimeInterface|string|int|null $date = null,
        ?string $format = null
    ): string {

        return self::format($date, $format ?? self::DATETIME_FORMAT);
    }

    /**
     * Get a Unix timestamp.
     */
    public static function timestamp(
        DateTimeInterface|string|int|null $date = null
    ): int {
        return self::parse($date)->getTimestamp();
    }

    /**
     * Convert a date/time to a Unix timestamp.
     *
     * Date and time are interpreted in the application timezone.
     */
    public static function to_timestamp(
        ?string $string_date = null,
        ?string $string_time = null
    ): int {

        if (!$string_date && !$string_time) {
            return self::timestamp();
        }

        $date = $string_date ?: self::current_date('Y-m-d');
        $time = $string_time ?: '00:00:00';

        return self::parse(
            $date . ' ' . $time
        )->getTimestamp();
    }

    /**
     * Convert Unix timestamp to a formatted date.
     */
    public static function from_timestamp(
        int $timestamp,
        ?string $format = null
    ): string {
        return self::format($timestamp, $format);
    }

    /**
     * Convert a time from 12-hour to 24-hour format.
     */
    public static function time_to_24(
        string $time,
        string $input_format = 'h:i:s a'
    ): string {

        return self::parse($time, $input_format)->format('H:i:s');
    }

    /**
     * Convert a time from 24-hour to 12-hour format.
     */
    public static function time_to_12(
        string $time,
        string $input_format = 'H:i:s'
    ): string {

        return self::parse($time, $input_format)->format('h:i:s a');
    }

    /**
     * Extract date components.
     */
    public static function components(
        DateTimeInterface|string|int|null $date = null
    ): array {

        $date = self::parse($date);

        return [
            'year'         => (int) $date->format('Y'),
            'month'        => (int) $date->format('m'),
            'day'          => (int) $date->format('d'),
            'hour'         => (int) $date->format('H'),
            'minute'       => (int) $date->format('i'),
            'second'       => (int) $date->format('s'),
            'day_of_week'  => (int) $date->format('w'),
            'iso_weekday'  => (int) $date->format('N'),
            'day_of_year'  => (int) $date->format('z') + 1,
            'week_of_year' => (int) $date->format('W'),
            'days_in_month'=> (int) $date->format('t'),
            'quarter'      => (int) ceil((int) $date->format('n') / 3),
            'timezone'     => $date->getTimezone()->getName(),
            'timestamp'    => $date->getTimestamp(),
        ];
    }

    /**
     * Individual date components.
     */
    public static function current_day(
        DateTimeInterface|string|int|null $date = null
    ): string {
        return self::format($date, 'd');
    }

    public static function current_month(
        DateTimeInterface|string|int|null $date = null
    ): string {
        return self::format($date, 'm');
    }

    public static function current_year(
        DateTimeInterface|string|int|null $date = null
    ): string {
        return self::format($date, 'Y');
    }

    public static function current_hour(
        DateTimeInterface|string|int|null $date = null
    ): string {
        return self::format($date, 'h');
    }

    public static function current_mins(
        DateTimeInterface|string|int|null $date = null
    ): string {
        return self::format($date, 'i');
    }

    public static function current_seconds(
        DateTimeInterface|string|int|null $date = null
    ): string {
        return self::format($date, 's');
    }

    public static function day_name(
        DateTimeInterface|string|int|null $date = null,
        bool $short = false
    ): string {
        return self::format($date, $short ? 'D' : 'l');
    }

    public static function month_name(
        DateTimeInterface|string|int|null $date = null,
        bool $short = false
    ): string {
        return self::format($date, $short ? 'M' : 'F');
    }

    public static function ordinal_suffix(
        DateTimeInterface|string|int|null $date = null
    ): string {
        return self::format($date, 'S');
    }

    /**
     * Date arithmetic.
     */
    public static function add_days(
        DateTimeInterface|string|int $date,
        int $days
    ): DateTimeImmutable {
        return self::parse($date)->modify(
            ($days >= 0 ? '+' : '') . $days . ' days'
        );
    }

    public static function subtract_days(
        DateTimeInterface|string|int $date,
        int $days
    ): DateTimeImmutable {
        return self::add_days($date, -$days);
    }

    public static function add_weeks(
        DateTimeInterface|string|int $date,
        int $weeks
    ): DateTimeImmutable {
        return self::parse($date)->modify(
            ($weeks >= 0 ? '+' : '') . $weeks . ' weeks'
        );
    }

    public static function add_months(
        DateTimeInterface|string|int $date,
        int $months
    ): DateTimeImmutable {
        return self::parse($date)->modify(
            ($months >= 0 ? '+' : '') . $months . ' months'
        );
    }

    public static function add_years(
        DateTimeInterface|string|int $date,
        int $years
    ): DateTimeImmutable {
        return self::parse($date)->modify(
            ($years >= 0 ? '+' : '') . $years . ' years'
        );
    }

    public static function add_hours(
        DateTimeInterface|string|int $date,
        int $hours
    ): DateTimeImmutable {
        return self::parse($date)->modify(
            ($hours >= 0 ? '+' : '') . $hours . ' hours'
        );
    }

    public static function add_minutes(
        DateTimeInterface|string|int $date,
        int $minutes
    ): DateTimeImmutable {
        return self::parse($date)->modify(
            ($minutes >= 0 ? '+' : '') . $minutes . ' minutes'
        );
    }

    public static function add_seconds(
        DateTimeInterface|string|int $date,
        int $seconds
    ): DateTimeImmutable {
        return self::parse($date)->modify(
            ($seconds >= 0 ? '+' : '') . $seconds . ' seconds'
        );
    }

    public static function add_interval(
        DateTimeInterface|string|int $date,
        DateInterval $interval
    ): DateTimeImmutable {
        return self::parse($date)->add($interval);
    }

    public static function subtract_interval(
        DateTimeInterface|string|int $date,
        DateInterval $interval
    ): DateTimeImmutable {
        return self::parse($date)->sub($interval);
    }

    /**
     * Date boundaries.
     */
    public static function start_of_day(
        DateTimeInterface|string|int $date
    ): DateTimeImmutable {
        return self::parse($date)->setTime(0, 0, 0);
    }

    public static function end_of_day(
        DateTimeInterface|string|int $date
    ): DateTimeImmutable {
        return self::parse($date)->setTime(23, 59, 59, 999999);
    }

    public static function start_of_week(
        DateTimeInterface|string|int $date,
        int $week_starts_on = 1
    ): DateTimeImmutable {

        if ($week_starts_on < 0 || $week_starts_on > 6) {
            throw new InvalidArgumentException(
                'Week start must be between 0 (Sunday) and 6 (Saturday).'
            );
        }

        $date = self::start_of_day($date);
        $current = (int) $date->format('w');
        $days_back = ($current - $week_starts_on + 7) % 7;

        return $date->modify("-{$days_back} days");
    }

    public static function end_of_week(
        DateTimeInterface|string|int $date,
        int $week_starts_on = 1
    ): DateTimeImmutable {

        return self::start_of_week($date, $week_starts_on)
            ->modify('+6 days')
            ->setTime(23, 59, 59, 999999);
    }

    public static function start_of_month(
        DateTimeInterface|string|int $date
    ): DateTimeImmutable {
        return self::parse($date)->modify('first day of this month')
            ->setTime(0, 0, 0);
    }

    public static function end_of_month(
        DateTimeInterface|string|int $date
    ): DateTimeImmutable {
        return self::parse($date)->modify('last day of this month')
            ->setTime(23, 59, 59, 999999);
    }

    public static function start_of_year(
        DateTimeInterface|string|int $date
    ): DateTimeImmutable {
        return self::parse($date)->setDate(
            (int) self::format($date, 'Y'), 1, 1
        )->setTime(0, 0, 0);
    }

    public static function end_of_year(
        DateTimeInterface|string|int $date
    ): DateTimeImmutable {
        return self::parse($date)->setDate(
            (int) self::format($date, 'Y'), 12, 31
        )->setTime(23, 59, 59, 999999);
    }

    public static function start_of_quarter(
        DateTimeInterface|string|int $date
    ): DateTimeImmutable {

        $date = self::parse($date);
        $month = (int) $date->format('n');
        $first_month = (int) (floor(($month - 1) / 3) * 3) + 1;

        return $date->setDate(
            (int) $date->format('Y'),
            $first_month,
            1
        )->setTime(0, 0, 0);
    }

    public static function end_of_quarter(
        DateTimeInterface|string|int $date
    ): DateTimeImmutable {
        return self::start_of_quarter($date)
            ->modify('+3 months')
            ->modify('-1 second')
            ->setMicrosecond(999999);
    }

    /**
     * Date comparisons.
     */
    public static function is_before(
        DateTimeInterface|string|int $first,
        DateTimeInterface|string|int $second
    ): bool {
        return self::timestamp($first) < self::timestamp($second);
    }

    public static function is_after(
        DateTimeInterface|string|int $first,
        DateTimeInterface|string|int $second
    ): bool {
        return self::timestamp($first) > self::timestamp($second);
    }

    public static function is_same(
        DateTimeInterface|string|int $first,
        DateTimeInterface|string|int $second
    ): bool {
        return self::timestamp($first) === self::timestamp($second);
    }

    public static function is_same_day(
        DateTimeInterface|string|int $first,
        DateTimeInterface|string|int $second
    ): bool {
        return self::format($first, 'Y-m-d') ===
            self::format($second, 'Y-m-d');
    }

    public static function is_same_month(
        DateTimeInterface|string|int $first,
        DateTimeInterface|string|int $second
    ): bool {
        return self::format($first, 'Y-m') ===
            self::format($second, 'Y-m');
    }

    public static function is_same_year(
        DateTimeInterface|string|int $first,
        DateTimeInterface|string|int $second
    ): bool {
        return self::format($first, 'Y') ===
            self::format($second, 'Y');
    }

    public static function is_between(
        DateTimeInterface|string|int $date,
        DateTimeInterface|string|int $start,
        DateTimeInterface|string|int $end,
        bool $inclusive = true
    ): bool {

        $value = self::timestamp($date);
        $from = self::timestamp($start);
        $to = self::timestamp($end);

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        return $inclusive
            ? $value >= $from && $value <= $to
            : $value > $from && $value < $to;
    }

    public static function is_today(
        DateTimeInterface|string|int $date
    ): bool {
        return self::is_same_day($date, self::now());
    }

    public static function is_yesterday(
        DateTimeInterface|string|int $date
    ): bool {
        return self::is_same_day($date, self::yesterday());
    }

    public static function is_tomorrow(
        DateTimeInterface|string|int $date
    ): bool {
        return self::is_same_day($date, self::tomorrow());
    }

    public static function is_weekend(
        DateTimeInterface|string|int $date
    ): bool {
        return in_array(
            (int) self::format($date, 'w'),
            [0, 6],
            true
        );
    }

    public static function is_weekday(
        DateTimeInterface|string|int $date
    ): bool {
        return !self::is_weekend($date);
    }

    public static function is_past(
        DateTimeInterface|string|int $date
    ): bool {
        return self::is_before($date, self::now());
    }

    public static function is_future(
        DateTimeInterface|string|int $date
    ): bool {
        return self::is_after($date, self::now());
    }

    public static function is_leap(int $year): bool {
        return ((int) (new DateTimeImmutable(
            "{$year}-01-01",
            self::timezone()
        ))->format('L')) === 1;
    }

    /**
     * Date validation.
     */
    public static function is_valid(
        string $date,
        ?string $format = null
    ): bool {
        try {
            self::parse(
                $date,
                $format ?? 'Y-m-d'
            );
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public static function is_valid_time(
        string $time,
        string $format = 'H:i:s'
    ): bool {
        return self::is_valid($time, $format);
    }

    public static function days_in_month(
        DateTimeInterface|string|int $date
    ): int {
        return (int) self::format($date, 't');
    }

    public static function days_in_year(
        DateTimeInterface|string|int $date
    ): int {
        return (int) self::format($date, 'L') ? 366 : 365;
    }

    public static function weeks_in_year(int $year): int {
        return (int) (new DateTimeImmutable(
            "{$year}-12-28",
            self::timezone()
        ))->format('W');
    }

    /**
     * Date differences.
     */
    public static function diff(
        DateTimeInterface|string|int $first,
        DateTimeInterface|string|int $second,
        bool $absolute = false
    ): DateInterval {

        return self::parse($first)->diff(
            self::parse($second),
            $absolute
        );
    }

    /**
     * Absolute difference in seconds.
     */
    public static function diff_seconds(
        DateTimeInterface|string|int $first,
        DateTimeInterface|string|int $second
    ): int {
        return abs(
            self::timestamp($first) - self::timestamp($second)
        );
    }

    public static function diff_minutes(
        DateTimeInterface|string|int $first,
        DateTimeInterface|string|int $second
    ): int {
        return intdiv(self::diff_seconds($first, $second), 60);
    }

    public static function diff_hours(
        DateTimeInterface|string|int $first,
        DateTimeInterface|string|int $second
    ): int {
        return intdiv(self::diff_seconds($first, $second), 3600);
    }

    public static function diff_days(
        DateTimeInterface|string|int $first,
        DateTimeInterface|string|int $second
    ): int {
        return intdiv(self::diff_seconds($first, $second), 86400);
    }

    /**
     * Human-readable difference.
     *
     * Returns non-zero units as an array.
     */
    public static function time_diff(
        DateTimeInterface|string|int $first,
        DateTimeInterface|string|int $second
    ): array {

        $seconds = self::diff_seconds($first, $second);

        $units = [
            'week'   => 604800,
            'day'    => 86400,
            'hour'   => 3600,
            'minute' => 60,
            'second' => 1,
        ];

        $parts = [];

        foreach ($units as $unit => $value) {

            $count = intdiv($seconds, $value);
            $seconds %= $value;

            if ($count > 0) {
                $parts[] = [
                    'label' => $unit . ($count === 1 ? '' : 's'),
                    'count' => $count,
                ];
            }
        }

        return $parts;
    }

    public static function time_diff_string(
        array $time_parts
    ): string {

        if (!$time_parts) {
            return 'Just now.';
        }

        $parts = array_map(
            fn($part) => $part['count'] . ' ' . $part['label'],
            $time_parts
        );

        if (count($parts) === 1) {
            return $parts[0];
        }

        $last = array_pop($parts);

        return implode(', ', $parts) . ' and ' . $last;
    }

    /**
     * Relative date expressions.
     */
    public static function relative(
        DateTimeInterface|string|int $date,
        ?DateTimeInterface $reference = null
    ): string {

        $date = self::parse($date);
        $reference = $reference
            ? self::parse($reference)
            : self::now();

        $seconds = $date->getTimestamp() -
            $reference->getTimestamp();

        $absolute = abs($seconds);

        if ($absolute < 10) {
            return 'Just now';
        }

        $units = [
            31536000 => 'year',
            2592000  => 'month',
            604800   => 'week',
            86400    => 'day',
            3600     => 'hour',
            60       => 'minute',
        ];

        foreach ($units as $size => $unit) {

            if ($absolute >= $size) {

                $count = (int) floor($absolute / $size);

                $label = $count . ' ' . $unit .
                    ($count === 1 ? '' : 's');

                return $seconds < 0
                    ? $label . ' ago'
                    : 'In ' . $label;
            }
        }

        return $seconds < 0 ? 'Just now' : 'In a moment';
    }

    /**
     * Contextual date expression.
     *
     * Today 10:30 AM
     * Yesterday 08:00 AM
     * Tomorrow 02:00 PM
     * Monday 10:30 AM
     * December 27, 2026
     */
    public static function contextual(
        DateTimeInterface|string|int $date,
        ?DateTimeInterface $reference = null
    ): string {

        $date = self::parse($date);
        $reference = $reference
            ? self::parse($reference)
            : self::now();

        $time = $date->format('h:i A');

        if (self::is_same_day($date, $reference)) {
            return 'Today ' . $time;
        }

        if (self::is_same_day($date, $reference->modify('-1 day'))) {
            return 'Yesterday ' . $time;
        }

        if (self::is_same_day($date, $reference->modify('+1 day'))) {
            return 'Tomorrow ' . $time;
        }

        return $date->format('F j, Y');
    }

    /**
     * Calculate age in years.
     */
    public static function age(
        DateTimeInterface|string|int $birth_date,
        DateTimeInterface|string|int|null $reference = null
    ): int {

        $birth = self::parse($birth_date);
        $reference = self::parse($reference);

        if ($birth > $reference) {
            throw new InvalidArgumentException(
                'Birth date cannot be in the future.'
            );
        }

        return $birth->diff($reference)->y;
    }

    /**
     * Timezone conversion.
     */
    public static function convert_timezone(
        DateTimeInterface|string|int $date,
        string $timezone,
        ?string $format = null
    ): string {

        return self::parse($date)
            ->setTimezone(new DateTimeZone($timezone))
            ->format($format ?? self::DATETIME_FORMAT);
    }

    /**
     * Generate dates between two dates.
     */
    public static function range(
        DateTimeInterface|string|int $start,
        DateTimeInterface|string|int $end,
        string $interval = 'P1D',
        bool $include_end = true
    ): array {

        $start = self::parse($start);
        $end = self::parse($end);

        if ($start > $end) {
            throw new InvalidArgumentException(
                'Start date must not be after end date.'
            );
        }

        $period = new DatePeriod(
            $start,
            new DateInterval($interval),
            $end,
            DatePeriod::INCLUDE_END_DATE
        );

        $dates = [];

        foreach ($period as $date) {
            if (!$include_end && $date == $end) {
                continue;
            }

            $dates[] = $date;
        }

        return $dates;
    }

    /**
     * Get dates in a month.
     */
    public static function days_in_calendar_month(
        int $year,
        int $month
    ): array {

        if (!checkdate($month, 1, $year)) {
            throw new InvalidArgumentException('Invalid year or month.');
        }

        $start = self::parse(
            sprintf('%04d-%02d-01', $year, $month)
        );

        $end = $start->modify('last day of this month');

        return self::range(
            $start,
            $end
        );
    }

    /**
     * Return a calendar grid for a month.
     *
     * Includes leading and trailing days from adjacent months.
     * Week starts on Sunday by default.
     *
     * Returns arrays rather than HTML.
     */
    public static function calendar_widget(
        DateTimeInterface|string|int|null $date = null,
        int $week_starts_on = 0
    ): array {

        $date = self::parse($date);
        $start = self::start_of_week(
            self::start_of_month($date),
            $week_starts_on
        );

        $end = self::end_of_week(
            self::end_of_month($date),
            $week_starts_on
        );

        $days = [];
        $cursor = $start;

        while ($cursor <= $end) {

            $days[] = [
                'date' => $cursor->format('Y-m-d'),
                'day' => (int) $cursor->format('j'),
                'month' => (int) $cursor->format('n'),
                'year' => (int) $cursor->format('Y'),
                'is_current_month' =>
                    $cursor->format('Y-m') === $date->format('Y-m'),
                'is_today' => self::is_today($cursor),
                'is_weekend' => self::is_weekend($cursor),
            ];

            $cursor = $cursor->modify('+1 day');
        }

        return [
            'year' => (int) $date->format('Y'),
            'month' => (int) $date->format('n'),
            'month_name' => $date->format('F'),
            'previous_month' => $date->modify('first day of this month')
                ->modify('-1 month'),
            'next_month' => $date->modify('first day of this month')
                ->modify('+1 month'),
            'days' => $days,
        ];
    }

    /**
     * Get available years for a date picker.
     */
    public static function get_years(
        DateTimeInterface|string|int|null $date = null,
        int $range = 100,
        bool $include_future = false
    ): array {

        if ($range < 0) {
            throw new InvalidArgumentException(
                'Year range cannot be negative.'
            );
        }

        $year = (int) self::format($date, 'Y');

        $years = range($year - $range, $year);

        if ($include_future) {
            $years = range($year - $range, $year + $range);
        }

        return array_reverse($years);
    }

    /**
     * Get the ISO weeks of a year.
     */
    public static function get_weeks_in_year(
        int $year
    ): array {

        $weeks = [];
        $total_weeks = self::weeks_in_year($year);

        for ($week = 1; $week <= $total_weeks; $week++) {

            $start = (new DateTimeImmutable(
                'now',
                self::timezone()
            ))->setISODate($year, $week, 1)->setTime(0, 0, 0);

            $end = $start->modify('+6 days')->setTime(23, 59, 59);

            $weeks[] = [
                'week_number' => $week,
                'week_name' => 'Week ' . $week,
                'week_start_date' => $start->format('Y-m-d'),
                'week_end_date' => $end->format('Y-m-d'),
            ];
        }

        return $weeks;
    }

    /**
     * Get the date corresponding to an ISO week.
     */
    public static function date_from_week(
        int $year,
        int $week,
        int $weekday = 1
    ): DateTimeImmutable {

        if (
            $week < 1 ||
            $week > self::weeks_in_year($year) ||
            $weekday < 1 ||
            $weekday > 7
        ) {
            throw new InvalidArgumentException('Invalid ISO week or weekday.');
        }

        return (new DateTimeImmutable('now', self::timezone()))
            ->setISODate($year, $week, $weekday)
            ->setTime(0, 0, 0);
    }

    /**
     * Count working days between two dates.
     *
     * Weekends are Saturday and Sunday.
     * Optional holidays are Y-m-d strings.
     */
    public static function working_days(
        DateTimeInterface|string|int $start,
        DateTimeInterface|string|int $end,
        array $holidays = []
    ): int {

        $start = self::start_of_day($start);
        $end = self::start_of_day($end);

        if ($start > $end) {
            throw new InvalidArgumentException(
                'Start date must not be after end date.'
            );
        }

        $holiday_set = array_fill_keys($holidays, true);
        $count = 0;

        while ($start <= $end) {

            if (
                self::is_weekday($start) &&
                !isset($holiday_set[$start->format('Y-m-d')])
            ) {
                $count++;
            }

            $start = $start->modify('+1 day');
        }

        return $count;
    }

    /**
     * Add working days to a date.
     */
    public static function add_working_days(
        DateTimeInterface|string|int $date,
        int $days,
        array $holidays = []
    ): DateTimeImmutable {

        $date = self::parse($date);
        $direction = $days < 0 ? -1 : 1;
        $remaining = abs($days);
        $holiday_set = array_fill_keys($holidays, true);

        while ($remaining > 0) {

            $date = $date->modify(
                ($direction > 0 ? '+' : '-') . '1 day'
            );

            if (
                self::is_weekday($date) &&
                !isset($holiday_set[$date->format('Y-m-d')])
            ) {
                $remaining--;
            }
        }

        return $date;
    }

}
