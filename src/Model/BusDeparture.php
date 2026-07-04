<?php

declare(strict_types=1);

namespace Runezj\TrafikClient\Model;

/**
 * An aggregated bus departure point (grouped by stop, line and planned time).
 */
final class BusDeparture
{
    public function __construct(
        public readonly int $id,
        public readonly int $busScheduleId,
        public readonly string $lineNumber,
        public readonly string $stopExtId,
        /** Clock portion of the scheduled departure (`HH:MM:SS`). */
        public readonly string $plannedTime,
        public readonly float $plannedMinutesSinceMidnight,
        /** Average delay in seconds; positive means departed after planned. */
        public readonly float $delaySeconds,
        public readonly int $minDelaySeconds,
        public readonly int $maxDelaySeconds,
        /** Number of departures aggregated into this point. */
        public readonly int $count,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: Cast::int($data, 'id'),
            busScheduleId: Cast::int($data, 'bus_schedule_id'),
            lineNumber: Cast::string($data, 'line_number'),
            stopExtId: Cast::string($data, 'stop_ext_id'),
            plannedTime: Cast::string($data, 'planned_time'),
            plannedMinutesSinceMidnight: Cast::float($data, 'planned_minutes_since_midnight'),
            delaySeconds: Cast::float($data, 'delay_seconds'),
            minDelaySeconds: Cast::int($data, 'min_delay_seconds'),
            maxDelaySeconds: Cast::int($data, 'max_delay_seconds'),
            count: Cast::int($data, 'count'),
        );
    }
}
