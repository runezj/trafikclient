<?php

declare(strict_types=1);

namespace Runezj\TrafikClient\Model;

/**
 * A single status update nested under a {@see Post}.
 */
final class StatusUpdate
{
    public function __construct(
        public readonly string $id,
        public readonly ?string $createdTime,
        public readonly ?string $text,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: Cast::string($data, 'id'),
            createdTime: Cast::nullableString($data, 'created_time'),
            text: Cast::nullableString($data, 'text'),
        );
    }
}
