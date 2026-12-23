<?php

declare(strict_types=1);

namespace Xternalsoft\LaravelPatrowl\Data;

final class MoveAssetResultData
{
    public function __construct(
        public AssetData $asset,
        /** @var array<int, string> */
        public array $createdTags,
        /** @var array<int, string> */
        public array $failedTags,
        public bool $sourceDeleted,
        /** @var array<AssetOwnerData> */
        public array $sourceOwners = [],
        /** @var array<AssetGroupLiteData> */
        public array $sourceGroups = [],
        /** False when the source protection could not be applied (the source is then kept), null when there was nothing to apply */
        public ?bool $protectionApplied = null,
        /** True when the asset already existed in the target organization and the source was merged into it */
        public bool $merged = false
    ) {}
}
