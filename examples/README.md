# LaravelPatrowl Examples

These scripts demonstrate how to use the `LaravelPatrowl` package to interact with the Patrowl API.

## Setup

Before running the scripts, ensure you have installed the dependencies:

```bash
composer install
```

## Running the Examples

All examples rely on environment variables for API configuration. You must provide your Patrowl API token (`PATROWL_API_TOKEN`) and optionally your default organization ID (`PATROWL_DEFAULT_ORGANIZATION_ID`) when running them.

### Assets & Controls Examples

These examples showcase managing assets and the new security controls integration:

#### 1. List Assets
```bash
PATROWL_API_TOKEN=your_token_here PATROWL_DEFAULT_ORGANIZATION_ID=your_org_id php examples/assets_list.php
```

#### 2. Get Asset Detail (with Tags, Groups & Technologies)
```bash
PATROWL_API_TOKEN=your_token_here php examples/assets_get.php <asset_id>
```

#### 3. Move an asset to another organization
The EASM or pentested protection of the source is applied to the new asset (it uses the credits of the target organization). The source asset is kept unless `--delete-source` is passed, and is always kept if the protection cannot be applied.

If the asset already exists in the target organization, nothing is changed unless `--merge-if-exists` is passed: the existing asset then receives the missing tags and the source protection when higher than its own.
```bash
PATROWL_API_TOKEN=your_token_here php examples/assets_move.php <asset_id> <target_organization_id> [--delete-source] [--merge-if-exists]
```

#### 4. List Controls (with Auto-Pagination)
```bash
PATROWL_API_TOKEN="your_token_here" php examples/controls_list.php
```

#### 5. Get Control Detail (with Related Assets & Vulnerabilities)
```bash
PATROWL_API_TOKEN="your_token_here" php examples/controls_get.php <control_id>
```

#### 6. List Warning Controls (Potentially Impacted only)
```bash
PATROWL_API_TOKEN="your_token_here" php examples/controls_warning_list.php
```

#### 7. List Recent Controls (Started during the last hour)
```bash
PATROWL_API_TOKEN="your_token_here" php examples/controls_recent_list.php
```

#### 8. List Assets of a Control (Impacted / Warning)
```bash
PATROWL_API_TOKEN="your_token_here" PATROWL_DEFAULT_ORGANIZATION_ID=<org_id> php examples/controls_assets_list.php <control_id>
```

#### 9. Warning Controls and their Assets, for every Organization
```bash
PATROWL_API_TOKEN="your_token_here" php examples/controls_warning_by_organization.php
```

### Risks Examples

These examples showcase risk and vulnerability management:

#### 10. List Risks
```bash
PATROWL_API_TOKEN=your_token_here PATROWL_DEFAULT_ORGANIZATION_ID=your_org_id php examples/risks_list.php
```

#### 11. Export Risks to CSV
```bash
PATROWL_API_TOKEN=your_token_here PATROWL_DEFAULT_ORGANIZATION_ID=your_org_id php examples/risks_export_csv.php
```

#### 12. List Risk Topics
```bash
PATROWL_API_TOKEN=your_token_here PATROWL_DEFAULT_ORGANIZATION_ID=your_org_id php examples/risks_topic_list.php
```

#### 13. List Risk Subtopics (returned within their topic)
```bash
PATROWL_API_TOKEN=your_token_here PATROWL_DEFAULT_ORGANIZATION_ID=your_org_id php examples/risks_subtopic_list.php
```

### Tags Examples

These examples showcase tag management (listing, creation, and bulk association):

#### 14. List Tags (with complete related assets & groups)
```bash
PATROWL_API_TOKEN=your_token_here PATROWL_DEFAULT_ORGANIZATION_ID=your_org_id php examples/tags_list.php
```

#### 15. Associate Tags (bulk)
```bash
PATROWL_API_TOKEN=your_token_here PATROWL_DEFAULT_ORGANIZATION_ID=your_org_id php examples/tags_associate.php <asset_id> <tag_id>
```

#### 16. Dissociate Tags (bulk)
```bash
PATROWL_API_TOKEN=your_token_here PATROWL_DEFAULT_ORGANIZATION_ID=your_org_id php examples/tags_dissociate.php <asset_id> <tag_id>
```

### Organizations Examples

These examples showcase managing and querying organization details:

#### 17. List Organizations
```bash
PATROWL_API_TOKEN="your_token_here" php examples/organizations_list.php
```

#### 18. Get Organization Details
```bash
PATROWL_API_TOKEN="your_token_here" php examples/organizations_get.php <organization_id>
```

### EASM Examples

#### 19. List any EASM resource
```bash
# resource: domains, ipv4s, resolutions, asns, services, webServers, certificates, vendors, products, technologies, technologyDetections, cves
PATROWL_API_TOKEN=your_token_here PATROWL_DEFAULT_ORGANIZATION_ID=your_org_id php examples/easm_list.php domains 20
```
