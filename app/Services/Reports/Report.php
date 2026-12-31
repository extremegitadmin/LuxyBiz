<?php

namespace App\Services\Reports;

use App\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * One report = one class. The controller, screen, CSV and print view are shared.
 *
 * To add a report: extend this class and add it to ReportRegistry::REPORTS.
 *
 * Column types: text, int, money (INR or the row's own currency), percent, date.
 */
abstract class Report
{
    /** URL part, e.g. "sales". */
    abstract public function key(): string;

    abstract public function title(): string;

    abstract public function description(): string;

    /** sales | finance | operations | customers : decides the permission. */
    abstract public function area(): string;

    /**
     * @param  array<string, string>  $f  cleaned filter values
     * @return array{columns: array<string, array{0:string,1:string}>, rows: Collection, summary?: array<string, string>, notes?: list<string>, chart?: array{label:string, value:string}}
     */
    abstract public function build(array $f): array;

    public function permission(): string
    {
        return 'admin.reports.' . $this->area();
    }

    /** @return array<string, array{label:string, type:string, options?:array<string,string>, default?:string}> */
    public function filters(): array
    {
        return [];
    }

    // ---- Shared filters ----------------------------------------------------

    protected function dateRange(string $fromLabel = 'From', string $toLabel = 'To', bool $defaultToFinancialYear = true): array
    {
        $now = CarbonImmutable::now($this->tz());
        $fyStart = CarbonImmutable::create($now->month >= 4 ? $now->year : $now->year - 1, 4, 1, 0, 0, 0, $this->tz());

        return [
            'from' => ['label' => $fromLabel, 'type' => 'date', 'default' => $defaultToFinancialYear ? $fyStart->toDateString() : ''],
            'to' => ['label' => $toLabel, 'type' => 'date', 'default' => $defaultToFinancialYear ? $now->toDateString() : ''],
        ];
    }

    protected function select(string $label, array $options, string $default = ''): array
    {
        return ['label' => $label, 'type' => 'select', 'options' => $options, 'default' => $default];
    }

    // ---- Shared helpers ----------------------------------------------------

    protected function tz(): string
    {
        return (string) config('reports.timezone', 'Asia/Kolkata');
    }

    /** Filter a UTC timestamp column by local (India) calendar days. */
    protected function between($query, $column, array $f)
    {
        if (($f['from'] ?? '') !== '') {
            $query->where($column, '>=', CarbonImmutable::parse($f['from'], $this->tz())->startOfDay()->utc());
        }
        if (($f['to'] ?? '') !== '') {
            $query->where($column, '<=', CarbonImmutable::parse($f['to'], $this->tz())->endOfDay()->utc());
        }

        return $query;
    }

    /** Travel date: the new column first, then the older one. */
    protected function betweenTravel(Builder $query, array $f): Builder
    {
        $col = 'COALESCE(bookings.travel_start_date, bookings.tour_date)';
        if (($f['from'] ?? '') !== '') {
            $query->whereRaw("$col >= ?", [$f['from']]);
        }
        if (($f['to'] ?? '') !== '') {
            $query->whereRaw("$col <= ?", [$f['to']]);
        }

        return $query;
    }

    /** Booking query with the date basis (booked on / travel date) applied. */
    protected function bookings(array $f): Builder
    {
        $query = Booking::query()->with(['user', 'tourPackage.category', 'tour']);

        return ($f['basis'] ?? 'booked') === 'travel'
            ? $this->betweenTravel($query, $f)
            : $this->between($query, 'bookings.created_at', $f);
    }

    protected function basisFilter(): array
    {
        return $this->select('Date means', ['booked' => 'Booked on', 'travel' => 'Travel date'], 'booked');
    }

    protected function isLive(Booking $b): bool
    {
        return ! in_array($b->status, Booking::RELEASED_STATUSES, true);
    }

    protected function day($value, bool $isTimestamp = false): ?string
    {
        if (! $value) {
            return null;
        }
        $date = CarbonImmutable::parse($value);

        return ($isTimestamp ? $date->setTimezone($this->tz()) : $date)->toDateString();
    }

    protected function travelDate(?Booking $b): ?string
    {
        return $this->day($b?->travel_start_date ?? $b?->tour_date);
    }

    protected function packageName(?Booking $b): string
    {
        return $b?->displayTitle() ?? 'Not linked';
    }

    /**
     * Convert a booking-currency amount to INR at the rate saved on the booking.
     * Returns null when a foreign-currency booking has no saved rate.
     */
    protected function inr(float $amount, ?string $currency, $rate): ?float
    {
        if (strtoupper((string) ($currency ?: 'INR')) === 'INR') {
            return round($amount, 2);
        }

        return (float) $rate > 0 ? round($amount / (float) $rate, 2) : null;
    }

    protected function missingRateNote(int $count): array
    {
        return $count > 0
            ? ["$count foreign-currency row(s) have no saved exchange rate and are left out of the INR totals."]
            : [];
    }

    protected function money(float $amount, string $currency = 'INR'): string
    {
        return $currency . ' ' . number_format($amount, 2);
    }

    protected function label(?string $value): string
    {
        return ucfirst(str_replace('_', ' ', (string) $value));
    }
}
