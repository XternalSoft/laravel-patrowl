<?php

declare(strict_types=1);

namespace Xternalsoft\LaravelPatrowl\Resources;

use InvalidArgumentException;
use Saloon\Http\Response;
use Saloon\PaginationPlugin\Paginator;
use Xternalsoft\LaravelPatrowl\Data\AddTagToAssetData;
use Xternalsoft\LaravelPatrowl\Data\AssetCountsData;
use Xternalsoft\LaravelPatrowl\Data\AssetData;
use Xternalsoft\LaravelPatrowl\Data\AssetTagData;
use Xternalsoft\LaravelPatrowl\Data\BulkAssociateTagsData;
use Xternalsoft\LaravelPatrowl\Data\CreateAssetData;
use Xternalsoft\LaravelPatrowl\Data\MoveAssetResultData;
use Xternalsoft\LaravelPatrowl\Data\ProtectionData;
use Xternalsoft\LaravelPatrowl\Data\TagData;
use Xternalsoft\LaravelPatrowl\Enums\AssetOutsideBusinessHoursEnum;
use Xternalsoft\LaravelPatrowl\Enums\AssetProtectionEnum;
use Xternalsoft\LaravelPatrowl\Exceptions\AssetAlreadyExistsException;
use Xternalsoft\LaravelPatrowl\LaravelPatrowl;
use Xternalsoft\LaravelPatrowl\Requests\Assets\AddTagToAssetRequest;
use Xternalsoft\LaravelPatrowl\Requests\Assets\BulkUpdateAssetsRequest;
use Xternalsoft\LaravelPatrowl\Requests\Assets\ClearAssetTagsRequest;
use Xternalsoft\LaravelPatrowl\Requests\Assets\CreateAssetRequest;
use Xternalsoft\LaravelPatrowl\Requests\Assets\DeleteAssetRequest;
use Xternalsoft\LaravelPatrowl\Requests\Assets\GetAssetCountsRequest;
use Xternalsoft\LaravelPatrowl\Requests\Assets\GetAssetRequest;
use Xternalsoft\LaravelPatrowl\Requests\Assets\GetAssetsRequest;
use Xternalsoft\LaravelPatrowl\Requests\Assets\RemoveAssetTagFromAssetRequest;
use Xternalsoft\LaravelPatrowl\Requests\Assets\UpdateAssetProtectionRequest;
use Xternalsoft\LaravelPatrowl\Requests\Assets\UpdateAssetRequest;
use Xternalsoft\LaravelPatrowl\Requests\AssetTags\BulkAssociateTagsRequest;
use Xternalsoft\LaravelPatrowl\Requests\AssetTags\BulkDissociateTagsRequest;

final readonly class AssetResource
{
    public function __construct(private LaravelPatrowl $connector) {}

    /**
     * Get all assets with auto-pagination.
     *
     * @param  array<string, mixed>  $queryParams
     *
     * @see https://developer.patrowl.io/#operation/get-assets
     */
    public function all(array $queryParams = []): Paginator
    {
        return $this->connector->paginate(new GetAssetsRequest(
            $queryParams,
            $this->connector->getLimit()
        ));
    }

    /**
     * Create a new asset.
     *
     * @throws AssetAlreadyExistsException
     *
     * @see https://developer.patrowl.io/#operation/assets_create
     */
    public function create(CreateAssetData $data): AssetData
    {
        return $this->connector->send(new CreateAssetRequest($data, $this->connector->getDefaultOrganizationId()))->dtoOrFail();
    }

    /**
     * Move an asset to another organization: the asset is created in the target
     * organization first, and the source is deleted only if that creation succeeded.
     *
     * Tags are matched by value in the target organization and created when missing.
     * The protection (EASM or pentested) is applied to the new asset: it uses the credits of the target organization.
     * If it cannot be applied, the source is kept.
     * Owners, teams and groups are not transferred (the source ones are returned in the result), and the history (findings, score,
     * controls) of the source asset is lost with its deletion.
     *
     * With `$mergeIfExists`, an asset already in the target organization receives the missing tags of the source and its
     * protection when higher than its own (never lowered). Its description, criticality and exposure are left as they are.
     *
     * @throws AssetAlreadyExistsException when the asset already exists in the target organization and `$mergeIfExists` is false (the source is left untouched)
     */
    public function move(int $assetId, int $targetOrganizationId, bool $deleteSource = true, bool $mergeIfExists = false): MoveAssetResultData
    {
        $source = $this->get($assetId);

        $targetTagIds = $this->connector->assetTags()->tags(['org_id' => $targetOrganizationId])
            ->collect()
            ->mapWithKeys(fn (TagData $tag): array => [$tag->value => $tag->id])
            ->all();

        $sourceTagValues = array_map(fn (AssetTagData $tag): string => $tag->value, $source->asset_tags ?? []);
        $existingTagIds = array_values(array_intersect_key($targetTagIds, array_flip($sourceTagValues)));
        $missingTagValues = array_values(array_diff($sourceTagValues, array_keys($targetTagIds)));
        $tagIdsToAttach = [];
        $merged = false;

        try {
            $asset = $this->create(new CreateAssetData(
                value: $source->value,
                organization: $targetOrganizationId,
                description: $source->description,
                criticality: $source->criticality,
                exposure: $source->exposure,
                tags: $existingTagIds ?: null,
            ));
        } catch (AssetAlreadyExistsException $exception) {
            $existingAssetId = (int) $exception->response->json('data.id');

            // Merging the source into itself would end up deleting the only copy.
            if (! $mergeIfExists || $existingAssetId === 0 || $existingAssetId === $assetId || $source->organization === $targetOrganizationId) {
                throw $exception;
            }

            $asset = $this->get($existingAssetId);
            $merged = true;

            $attachedValues = array_map(fn (AssetTagData $tag): string => $tag->value, $asset->asset_tags ?? []);
            $tagIdsToAttach = array_values(array_intersect_key($targetTagIds, array_flip(array_diff($sourceTagValues, $attachedValues))));
        }

        $createdTags = [];
        $failedTags = [];

        if ($tagIdsToAttach !== []) {
            $response = $this->connector->send(new BulkAssociateTagsRequest(new BulkAssociateTagsData([$asset->id], $tagIdsToAttach), $targetOrganizationId));

            if ($response->failed()) {
                $failedTags = array_keys(array_intersect($targetTagIds, $tagIdsToAttach));
            }
        }

        foreach ($missingTagValues as $value) {
            $response = $this->addTag($asset->id, new AddTagToAssetData($value, $targetOrganizationId));

            if ($response->successful()) {
                $createdTags[] = $value;
            } else {
                $failedTags[] = $value;
            }
        }

        $protectionApplied = $this->copyProtection($source, $asset, $targetOrganizationId);

        $sourceDeleted = $deleteSource && $protectionApplied !== false && $this->delete($assetId)->successful();

        return new MoveAssetResultData($asset, $createdTags, $failedTags, $sourceDeleted, $source->asset_owners, $source->groups ?? [], $protectionApplied, $merged);
    }

    /**
     * Set the protection level of an asset.
     *
     * @see https://developer.patrowl.io/#operation/assets_protection_partial_update
     */
    public function updateProtection(int $id, AssetProtectionEnum $protection, ?AssetOutsideBusinessHoursEnum $outsideBusinessHours = null, ?int $orgId = null): Response
    {
        return $this->connector->send(new UpdateAssetProtectionRequest($id, $protection, $outsideBusinessHours, $orgId));
    }

    /**
     * Get a specific asset.
     *
     * @see https://developer.patrowl.io/#operation/assets_retrieve
     */
    public function get(int $id): AssetData
    {
        return $this->connector->send(new GetAssetRequest($id))->dtoOrFail();
    }

    /**
     * Update an asset.
     *
     * @param  array<string, mixed>  $data
     *
     * @see https://developer.patrowl.io/#operation/assets_partial_update
     */
    public function update(int $id, array $data): AssetData
    {
        return $this->connector->send(new UpdateAssetRequest($id, $data))->dtoOrFail();
    }

    /**
     * Delete an asset.
     *
     * @see https://developer.patrowl.io/#operation/assets_delete
     */
    public function delete(int $id): Response
    {
        return $this->connector->send(new DeleteAssetRequest($id));
    }

    /**
     * Update several assets.
     *
     * @param  array<string, mixed>  $data
     *
     * @see https://developer.patrowl.io/#operation/assets_bulk_partial_update
     */
    public function bulkUpdate(array $data): Response
    {
        return $this->connector->send(new BulkUpdateAssetsRequest($data));
    }

    /**
     * Get the number of items related to an asset (vulnerabilities, risks, CVEs, ...).
     *
     * @see https://developer.patrowl.io/#operation/assets_counts_retrieve
     */
    public function counts(int $id): AssetCountsData
    {
        return $this->connector->send(new GetAssetCountsRequest($id))->dtoOrFail();
    }

    /**
     * Replace the tags of an asset by a list of tag IDs. An empty array removes all tags.
     *
     * The API has no replace endpoint: the new tags are added first, then the other ones are removed,
     * so a failure never leaves the asset without tags. Not atomic: check the returned response.
     *
     * @param  array<int, int>  $tagIds
     * @param  int|null  $orgId  organization of the asset (defaults to the configured one), required unless `$tagIds` is empty
     *
     * @throws InvalidArgumentException when no organization is available to add the tags
     */
    public function syncTags(int $assetId, array $tagIds, ?int $orgId = null): Response
    {
        if ($tagIds === []) {
            return $this->connector->send(new ClearAssetTagsRequest($assetId));
        }

        $orgId ??= $this->connector->getDefaultOrganizationId();

        if ($orgId === null) {
            throw new InvalidArgumentException('An organization ID is required to sync asset tags.');
        }

        $currentTagIds = array_map(fn (AssetTagData $tag): int => $tag->id, $this->get($assetId)->asset_tags ?? []);
        $response = $this->connector->send(new BulkAssociateTagsRequest(new BulkAssociateTagsData([$assetId], $tagIds), $orgId));
        $obsoleteTagIds = array_values(array_diff($currentTagIds, $tagIds));

        if ($response->failed() || $obsoleteTagIds === []) {
            return $response;
        }

        return $this->connector->send(new BulkDissociateTagsRequest([$assetId], $obsoleteTagIds));
    }

    /**
     * Remove a specific AssetTag from an asset.
     *
     * @see https://developer.patrowl.io/?shell#assets_remove_tag
     */
    public function removeTag(int $assetId, int $tagId): Response
    {
        return $this->connector->send(new RemoveAssetTagFromAssetRequest($assetId, $tagId));
    }

    /**
     * Add a tag to an asset.
     *
     * @see https://developer.patrowl.io/#operation/assets_add_tag
     */
    public function addTag(int $assetId, AddTagToAssetData $data): Response
    {
        return $this->connector->send(new AddTagToAssetRequest($assetId, $data, $this->connector->getDefaultOrganizationId()));
    }

    /**
     * @return bool|null null when there is nothing to apply (source unprotected, or target already as protected)
     */
    private function copyProtection(AssetData $source, AssetData $target, int $targetOrganizationId): ?bool
    {
        $protection = AssetProtectionEnum::tryFrom($source->protection->status ?? '');

        $levels = [AssetProtectionEnum::UNPROTECTED->value => 0, AssetProtectionEnum::EASM->value => 1, AssetProtectionEnum::PENTESTED->value => 2];

        if ($protection === null || $levels[$protection->value] <= ($levels[$target->protection->status ?? ''] ?? 0)) {
            return null;
        }

        $response = $this->updateProtection($target->id, $protection, $source->outside_business_hours, $targetOrganizationId);

        if ($response->failed()) {
            return false;
        }

        $target->protection = new ProtectionData($protection->value, $target->protection->availability);

        return true;
    }
}
