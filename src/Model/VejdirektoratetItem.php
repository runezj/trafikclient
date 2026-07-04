<?php

declare(strict_types=1);

namespace Runezj\TrafikClient\Model;

/**
 * A Vejdirektoratet road announcement.
 */
final class VejdirektoratetItem
{
    public function __construct(
        public readonly string $apiId,
        public readonly ?string $title,
        public readonly ?string $summary,
        public readonly ?string $type,
        public readonly ?string $region,
        /** Date and time in `Y-m-d H:i:s` format. */
        public readonly ?string $createdDate,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            apiId: Cast::string($data, 'api_id'),
            title: Cast::nullableString($data, 'title'),
            summary: Cast::nullableString($data, 'summary'),
            type: Cast::nullableString($data, 'type'),
            region: Cast::nullableString($data, 'region'),
            createdDate: Cast::nullableString($data, 'created_date'),
        );
    }
}
