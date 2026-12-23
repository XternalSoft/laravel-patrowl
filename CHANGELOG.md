# Changelog

All notable changes to `laravel-patrowl` will be documented in this file.

## Unreleased

Aligned with Patrowl API **2.46.0**. Contains breaking changes, see [UPGRADE.md](UPGRADE.md).

### Fixed

- `assets()->move()` now applies the EASM or pentested protection of the source to the new asset, and keeps the source if that fails.
- `assets()->delete()` (and so `move()`) now calls the documented `DELETE /assets/` instead of `/assets/delete`.
- `organizations()->all()` and `get()` now call `/organizations`.
- `AssetData::fromApi()` no longer fails when `exposure` is absent.

### Added

- `assets()->counts()` returning `AssetCountsData`.
- `assets()->updateProtection()` and `AssetProtectionEnum`.
- `mergeIfExists` option on `assets()->move()` (disabled by default).
- Cloud hosting fields on `Ipv4Data` (`cloudRegion`, `cloudRegionLocation`, `cloudServices`) and `registryNetwork`.
- `kind`, `lightDescription` and `details` on risks, `lastSeenAt` and `asset` on `RiskData`.
- `subtopics` and `isAvailable` on `RiskTopicData`.
- New fields on asset, asset group, CVE, ASN and control vulnerability DTOs.

### Changed

- `assets()->syncTags()` is built on `/assets/tags/`, is no longer a single call and accepts an optional `$orgId`.
- `AssetData::$is_active`, `$liveness`, `$exposure` and `OrganizationFeaturesData::$riskInsightsEnabled`, `$technologiesEnabled` are nullable: `null` when the API does not send them.

### Removed

- `assets()->refreshScore()` and `risks()->subtopics()`: their endpoints are no longer in the API.

## 2.1.0

### Changed

- Aligned with Patrowl API **2.40.0** (minimum supported version is now 2.40).
- `assets()->syncTags()` now sends the tag IDs as `ids` (the API dropped `tags`).
- `risks()->get()` now sends `org_id` (required by the API) and accepts an optional `$orgId`, defaulting to the configured organization.
- `AssetData::$asset_owners` is now a non-nullable `array<AssetOwnerData>` (never `null` since API 2.39.1).
- `AssetInListData::$scoreLevel` is now `?int` (the API returns an integer).

### Removed

- Unused `AssetTagPolicyData` and `AssetTagPolicyFilterData` DTOs (no endpoint used them and they no longer matched the API).

### Notes

- The API no longer accepts `unknown` for the `service_state` filter of the assets endpoints.
