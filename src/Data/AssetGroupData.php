<?php

declare(strict_types=1);

namespace Xternalsoft\LaravelPatrowl\Data;

final class AssetGroupData
{
    public function __construct(
        public string $title,
        public ?int $id = null,
        public ?string $description = null,
        public string $scope = 'private',
        /** @var array<int, mixed> */
        public array $tags = [],
        /** @var array<int, mixed> */
        public array $assets = [],
        /** @var array<int, mixed> */
        public array $owners = [],
        public ?int $assetsCount = null,
        public ?string $createdAt = null,
        public ?string $updatedAt = null,
        public ?int $todosCount = null,
        public ?int $commentsCount = null,
        /** @var array{assets: int, vulnerabilities: int, risks: int, assets_with_risks: int}|null */
        public ?array $counts = null,
        public ?int $organization = null,
        public ?int $criticality = null,
        public ?bool $isDynamic = null,
        /** @var array<int, mixed> */
        public array $filters = [],
        /** @var array<int, mixed> */
        public array $teams = [],
        /** @var array<int, mixed> */
        public array $assetGroupOwners = [],
        /** @var array<int, mixed> */
        public array $assetGroupTags = [],
        /** @var array<string, mixed>|null */
        public ?array $subnet = null
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromApi(array $data): self
    {
        return new self(
            title: $data['title'],
            id: $data['id'] ?? null,
            description: $data['description'] ?? null,
            scope: $data['scope'] ?? 'private',
            tags: $data['tags'] ?? [],
            assets: $data['assets'] ?? [],
            owners: $data['owners'] ?? [],
            assetsCount: $data['assets_count'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
            todosCount: $data['todos_count'] ?? null,
            commentsCount: $data['comments_count'] ?? null,
            counts: $data['counts'] ?? null,
            organization: $data['organization'] ?? null,
            criticality: $data['criticality'] ?? null,
            isDynamic: $data['is_dynamic'] ?? null,
            filters: $data['filters'] ?? [],
            teams: $data['teams'] ?? [],
            assetGroupOwners: $data['asset_group_owners'] ?? [],
            assetGroupTags: $data['asset_group_tags'] ?? [],
            subnet: $data['subnet'] ?? null
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'id' => $this->id,
            'description' => $this->description,
            'scope' => $this->scope,
            'tags' => $this->tags,
            'assets' => $this->assets,
            'owners' => $this->owners,
            'assets_count' => $this->assetsCount,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
            'todos_count' => $this->todosCount,
            'comments_count' => $this->commentsCount,
            'counts' => $this->counts,
            'organization' => $this->organization,
            'criticality' => $this->criticality,
            'is_dynamic' => $this->isDynamic,
            'filters' => $this->filters,
            'teams' => $this->teams,
            'asset_group_owners' => $this->assetGroupOwners,
            'asset_group_tags' => $this->assetGroupTags,
            'subnet' => $this->subnet,
        ];
    }
}
