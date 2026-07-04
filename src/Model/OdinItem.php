<?php

declare(strict_types=1);

namespace Runezj\TrafikClient\Model;

/**
 * An Odin message record.
 */
final class OdinItem
{
    public function __construct(
        public readonly int $id,
        /** Datetime in ISO format if available. */
        public readonly ?string $isoDate,
        public readonly ?string $responders,
        public readonly ?string $pubdate,
        public readonly ?string $title,
        /** Text extracted between `Førstemelding:` and `Station:`. */
        public readonly ?string $firstMessage,
        /** Text extracted after `Station:`. */
        public readonly ?string $station,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: Cast::int($data, 'id'),
            isoDate: Cast::nullableString($data, 'iso_date'),
            responders: Cast::nullableString($data, 'responders'),
            pubdate: Cast::nullableString($data, 'pubdate'),
            title: Cast::nullableString($data, 'title'),
            firstMessage: Cast::nullableString($data, 'first_message'),
            station: Cast::nullableString($data, 'station'),
        );
    }
}
