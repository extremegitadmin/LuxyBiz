<?php

namespace App\Services\Masters;

use App\Models\GstRate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** All the GST period rules in one place: lookup by date, overlap check, gap report. */
class GstRateService
{
    /** The rate that applies on a day, or null when no period covers it. Bookings must refuse to price a null. */
    public function rateOn(\DateTimeInterface|string $day): ?GstRate
    {
        $d = Carbon::parse($day)->startOfDay();

        return GstRate::query()->get()->first(fn (GstRate $r) => $this->covers($r, $d));
    }

    /**
     * Rows whose period touches the given one. A null $to means "until changed".
     * The shared edge day counts: 1 Oct-30 Dec and 30 Dec-31 Mar overlap.
     *
     * @return Collection<int, GstRate>
     */
    public function overlapping(\DateTimeInterface|string $from, \DateTimeInterface|string|null $to, ?int $ignoreId = null): Collection
    {
        $from = Carbon::parse($from)->startOfDay();
        $to = $to === null ? null : Carbon::parse($to)->startOfDay();

        return GstRate::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->orderBy('valid_from')
            ->get()
            ->filter(function (GstRate $r) use ($from, $to) {
                $startsBeforeOurEnd = $to === null || $r->valid_from->lte($to);
                $endsAfterOurStart = $r->valid_to === null || $r->valid_to->gte($from);

                return $startsBeforeOurEnd && $endsAfterOurStart;
            })
            ->values();
    }

    /**
     * Days with no GST rate between periods, e.g. 31 Dec when one row ends 30 Dec and the next starts 1 Jan.
     *
     * @return list<array{from: Carbon, to: Carbon}>
     */
    public function gaps(): array
    {
        $rows = GstRate::query()->orderBy('valid_from')->get()->values();
        $gaps = [];
        for ($i = 0; $i < $rows->count() - 1; $i++) {
            $end = $rows[$i]->valid_to;
            $nextStart = $rows[$i + 1]->valid_from;
            if ($end !== null && $end->copy()->addDay()->lt($nextStart)) {
                $gaps[] = ['from' => $end->copy()->addDay(), 'to' => $nextStart->copy()->subDay()];
            }
        }

        return $gaps;
    }

    private function covers(GstRate $r, Carbon $d): bool
    {
        return $r->valid_from->lte($d) && ($r->valid_to === null || $r->valid_to->gte($d));
    }
}
