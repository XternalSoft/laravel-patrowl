<?php

declare(strict_types=1);

namespace Xternalsoft\LaravelPatrowl\Data;

final readonly class RiskTopicData
{
    public function __construct(
        public int $id,
        public string $title,
        public string $slug,
        public ?bool $isAvailable = null,
        /** @var array<int, RiskSubtopicData> */
        public array $subtopics = []
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromApi(array $data): self
    {
        return new self(
            id: $data['id'],
            title: $data['title'] ?? $data['name'] ?? '',
            slug: $data['slug'] ?? '',
            isAvailable: $data['is_available'] ?? null,
            subtopics: array_map(fn (array $item) => RiskSubtopicData::fromApi($item), $data['subtopics'] ?? [])
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'is_available' => $this->isAvailable,
            'subtopics' => array_map(fn (RiskSubtopicData $item) => $item->toArray(), $this->subtopics),
        ];
    }
}
