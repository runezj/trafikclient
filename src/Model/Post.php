<?php

declare(strict_types=1);

namespace Runezj\TrafikClient\Model;

/**
 * A traffic incident post with its nested status updates.
 *
 * Updates are ordered oldest first (by `created_time` ascending), as the API
 * documents.
 */
final class Post
{
    /**
     * @param list<StatusUpdate> $updates
     */
    public function __construct(
        public readonly string $id,
        public readonly ?string $region,
        public readonly ?string $type,
        public readonly ?string $subtype,
        public readonly ?string $text,
        public readonly ?string $updatedBy,
        public readonly ?bool $deleted,
        public readonly ?bool $highlight,
        public readonly ?string $image,
        public readonly ?string $imageCredits,
        public readonly ?string $link,
        public readonly ?string $linkText,
        public readonly ?string $createdBy,
        public readonly ?bool $concluded,
        public readonly ?string $sortTime,
        public readonly ?string $createdTime,
        public readonly ?string $updatedTime,
        public readonly ?int $version,
        public readonly ?float $longitude,
        public readonly ?float $latitude,
        public readonly array $updates,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $rawUpdates = $data['updates'] ?? [];
        $updates = [];
        if (\is_array($rawUpdates)) {
            foreach ($rawUpdates as $update) {
                if (\is_array($update)) {
                    $updates[] = StatusUpdate::fromArray($update);
                }
            }
        }

        return new self(
            id: Cast::string($data, 'id'),
            region: Cast::nullableString($data, 'region'),
            type: Cast::nullableString($data, 'type'),
            subtype: Cast::nullableString($data, 'subtype'),
            text: Cast::nullableString($data, 'text'),
            updatedBy: Cast::nullableString($data, 'updated_by'),
            deleted: Cast::nullableBool($data, 'deleted'),
            highlight: Cast::nullableBool($data, 'highlight'),
            image: Cast::nullableString($data, 'image'),
            imageCredits: Cast::nullableString($data, 'image_credits'),
            link: Cast::nullableString($data, 'link'),
            linkText: Cast::nullableString($data, 'link_text'),
            createdBy: Cast::nullableString($data, 'created_by'),
            concluded: Cast::nullableBool($data, 'concluded'),
            sortTime: Cast::nullableString($data, 'sort_time'),
            createdTime: Cast::nullableString($data, 'created_time'),
            updatedTime: Cast::nullableString($data, 'updated_time'),
            version: Cast::nullableInt($data, 'version'),
            longitude: Cast::nullableFloat($data, 'longitude'),
            latitude: Cast::nullableFloat($data, 'latitude'),
            updates: $updates,
        );
    }
}
