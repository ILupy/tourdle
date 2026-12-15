<?php

namespace App\Concerns;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Livewire\Attributes\Url;
use Throwable;

/**
 * A from-to day range picked on a page (kept in the URL). Anything that does
 * not parse falls back to the default span; the range never ends after today
 * and never gets longer than the page allows.
 */
trait FiltersDateRange
{
    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    /**
     * How many days the range covers when nothing is picked.
     */
    abstract protected function defaultRangeDays(): int;

    /**
     * The longest range the page can show.
     */
    abstract protected function maxRangeDays(): int;

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function dateRange(): array
    {
        $to = $this->parseDay($this->to) ?? today();
        $to = $to->isAfter(today()) ? today() : $to;

        $from = $this->parseDay($this->from) ?? $to->subDays($this->defaultRangeDays() - 1);

        if ($from->isAfter($to)) {
            [$from, $to] = [$to, $from];
        }

        if ($from->diffInDays($to) >= $this->maxRangeDays()) {
            $from = $to->subDays($this->maxRangeDays() - 1);
        }

        return [$from, $to];
    }

    /**
     * Pick one of the quick ranges: the last given number of days.
     */
    public function lastDays(int $days): void
    {
        $days = max(1, min($days, $this->maxRangeDays()));

        $this->from = today()->subDays($days - 1)->toDateString();
        $this->to = today()->toDateString();
    }

    protected function parseDay(string $value): ?CarbonImmutable
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return CarbonImmutable::instance(Date::createFromFormat('!Y-m-d', $value));
        } catch (Throwable) {
            return null;
        }
    }
}
