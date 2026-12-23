<?php

declare(strict_types=1);

use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;
use Xternalsoft\LaravelPatrowl\Data\AddTagToAssetData;
use Xternalsoft\LaravelPatrowl\Data\AssetData;
use Xternalsoft\LaravelPatrowl\Data\AssetGroupLiteData;
use Xternalsoft\LaravelPatrowl\Data\AssetInListData;
use Xternalsoft\LaravelPatrowl\Data\AssetOwnerData;
use Xternalsoft\LaravelPatrowl\Data\AssetScreenshotData;
use Xternalsoft\LaravelPatrowl\Data\CreateAssetData;
use Xternalsoft\LaravelPatrowl\Data\DomainLiteData;
use Xternalsoft\LaravelPatrowl\Data\RelatedTechnologyData;
use Xternalsoft\LaravelPatrowl\Exceptions\AssetAlreadyExistsException;
use Xternalsoft\LaravelPatrowl\Facades\LaravelPatrowl;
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

function getFakeAssetData(array $overrides = []): array
{
    return array_merge([
        'id' => 1,
        'value' => 'asset.com',
        'criticality' => 1,
        'type' => 'domain',
        'description' => 'Asset',
        'exposure' => 'external',
        'is_active' => true,
        'score' => 0,
        'protection' => ['status' => 'unprotected', 'availability' => 'available'],
        'created_by' => 'test',
        'score_level' => 0,
        'ip_state' => 'running',
        'liveness' => 'up',
        'has_webservers' => false,
    ], $overrides);
}

it('can update an asset', function () {
    config()->set('patrowl.api_token', 'fake-token');

    $mockClient = new MockClient([
        UpdateAssetRequest::class => MockResponse::make(getFakeAssetData(['value' => 'updated-asset.com']), 200),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    $asset = LaravelPatrowl::assets()->update(1, ['value' => 'updated-asset.com']);

    $mockClient->assertSent(UpdateAssetRequest::class);
    expect($asset)->toBeInstanceOf(AssetData::class)
        ->id->toBe(1)
        ->value->toBe('updated-asset.com');
});

it('throws when creating an asset that already exists', function () {
    config()->set('patrowl.api_token', 'fake-token');

    $mockClient = new MockClient([
        CreateAssetRequest::class => MockResponse::make(['status' => 'already_exists', 'message' => 'Asset already exists', 'data' => ['id' => 1]], 208),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    LaravelPatrowl::assets()->create(new CreateAssetData(value: 'asset.com', organization: 1));
})->throws(AssetAlreadyExistsException::class);

it('maps screenshot on asset detail', function () {
    config()->set('patrowl.api_token', 'fake-token');

    $mockClient = new MockClient([
        GetAssetRequest::class => MockResponse::make(getFakeAssetData(['screenshot' => ['url' => 'https://cdn/shot.png', 'taken_at' => '2026-09-20T06:00:00Z']]), 200),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    expect(LaravelPatrowl::assets()->get(1)->screenshot)->toBeInstanceOf(AssetScreenshotData::class)
        ->url->toBe('https://cdn/shot.png')
        ->takenAt->toBe('2026-09-20T06:00:00Z');
});

it('maps related technologies and thumbnail in asset list', function () {
    $asset = AssetInListData::fromApi([
        'id' => 1,
        'thumbnail' => ['url' => 'https://cdn/thumb.png', 'taken_at' => null],
        'related_technologies' => [
            ['id' => 1, 'product' => 'nginx', 'vendor' => 'F5', 'version' => '1.25.3', 'impacted_by_cve' => true],
            ['id' => 2, 'product' => 'openssl'],
        ],
    ]);

    expect($asset->thumbnail?->url)->toBe('https://cdn/thumb.png')
        ->and($asset->relatedTechnologies)->toHaveCount(2)
        ->and($asset->relatedTechnologies[0])->toBeInstanceOf(RelatedTechnologyData::class)
        ->and($asset->relatedTechnologies[0]->product)->toBe('nginx')
        ->and($asset->toArray()['related_technologies'][1]['product'])->toBe('openssl');
});

it('can delete an asset', function () {
    config()->set('patrowl.api_token', 'fake-token');

    $mockClient = new MockClient([
        DeleteAssetRequest::class => MockResponse::make([], 204),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    $response = LaravelPatrowl::assets()->delete(1);

    $mockClient->assertSent(fn (DeleteAssetRequest $request) => $request->resolveEndpoint() === '/assets/'
        && $request->body()->all() === ['assets_id' => [1]]);
    expect($response->status())->toBe(204);
});

it('can bulk update assets', function () {
    config()->set('patrowl.api_token', 'fake-token');

    $mockClient = new MockClient([
        BulkUpdateAssetsRequest::class => MockResponse::make([], 200),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    $response = LaravelPatrowl::assets()->bulkUpdate(['asset_ids' => [1, 2], 'criticality' => 3]);

    // The trailing slash matters: without it the API redirects and the PATCH is replayed as a GET.
    $mockClient->assertSent(fn (BulkUpdateAssetsRequest $request) => $request->resolveEndpoint() === '/assets/'
        && $request->body()->all() === ['asset_ids' => [1, 2], 'criticality' => 3]);
    expect($response->status())->toBe(200);
});

it('can get the counts of an asset', function () {
    config()->set('patrowl.api_token', 'fake-token');

    $mockClient = new MockClient([
        GetAssetCountsRequest::class => MockResponse::make(['vulnerabilities' => 3, 'dns_records' => 2]),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    $counts = LaravelPatrowl::assets()->counts(1);

    $mockClient->assertSent(fn (GetAssetCountsRequest $request) => $request->resolveEndpoint() === '/assets/1/counts');
    expect($counts)->vulnerabilities->toBe(3)->dnsRecords->toBe(2)->risks->toBe(0);
});

it('syncs tags by adding the new ones before removing the obsolete ones', function () {
    config()->set('patrowl.api_token', 'fake-token');
    config()->set('patrowl.default_organization_id', 456);

    $mockClient = new MockClient([
        GetAssetRequest::class => MockResponse::make(getFakeAssetData(['asset_tags' => [
            ['id' => 1, 'value' => 'kept', 'organization' => 456],
            ['id' => 9, 'value' => 'obsolete', 'organization' => 456],
        ]])),
        BulkAssociateTagsRequest::class => MockResponse::make([]),
        BulkDissociateTagsRequest::class => MockResponse::make([]),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    expect(LaravelPatrowl::assets()->syncTags(1, [1, 2])->successful())->toBeTrue();

    $sent = array_map(fn (Response $response) => $response->getPendingRequest()->getRequest(), $mockClient->getRecordedResponses());

    expect(array_map(fn (object $request) => $request::class, $sent))->toBe([GetAssetRequest::class, BulkAssociateTagsRequest::class, BulkDissociateTagsRequest::class])
        ->and($sent[1]->body()->all())->toBe(['asset_ids' => [1], 'tag_ids' => [1, 2], 'organization_id' => 456])
        ->and($sent[2]->body()->all())->toBe(['asset_ids' => [1], 'tag_ids' => [9]]);
});

it('keeps the existing tags when adding the new ones fails', function () {
    config()->set('patrowl.api_token', 'fake-token');

    $mockClient = new MockClient([
        GetAssetRequest::class => MockResponse::make(getFakeAssetData(['asset_tags' => [['id' => 9, 'value' => 'old', 'organization' => 456]]])),
        BulkAssociateTagsRequest::class => MockResponse::make([], 400),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    expect(LaravelPatrowl::assets()->syncTags(1, [2], 456)->failed())->toBeTrue();
    $mockClient->assertNotSent(BulkDissociateTagsRequest::class);
});

it('clears all tags when syncing an empty list', function () {
    config()->set('patrowl.api_token', 'fake-token');

    $mockClient = new MockClient([ClearAssetTagsRequest::class => MockResponse::make([])]);

    LaravelPatrowl::withMockClient($mockClient);

    LaravelPatrowl::assets()->syncTags(1, []);

    $mockClient->assertSent(fn (ClearAssetTagsRequest $request) => $request->resolveEndpoint() === '/assets/tags/'
        && $request->body()->all() === ['asset_ids' => [1], 'clear' => true]);
});

it('refuses to sync tags without an organization, before sending anything', function () {
    config()->set('patrowl.api_token', 'fake-token');
    config()->set('patrowl.default_organization_id', null);

    $mockClient = new MockClient([]);
    LaravelPatrowl::withMockClient($mockClient);

    expect(fn () => LaravelPatrowl::assets()->syncTags(1, [2]))->toThrow(InvalidArgumentException::class);
    $mockClient->assertNothingSent();
});

it('can remove a specific asset tag', function () {
    config()->set('patrowl.api_token', 'fake-token');

    $mockClient = new MockClient([
        RemoveAssetTagFromAssetRequest::class => MockResponse::make([], 204),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    $response = LaravelPatrowl::assets()->removeTag(1, 1);

    $mockClient->assertSent(RemoveAssetTagFromAssetRequest::class);
    $mockClient->assertSent(function (RemoveAssetTagFromAssetRequest $request) {
        return $request->resolveEndpoint() === '/assets/tags/'
            && $request->body()->all() === ['asset_ids' => [1], 'tag_ids' => [1]];
    });

    expect($response)->toBeInstanceOf(Response::class);
    expect($response->status())->toBe(204);
});

it('can create an asset', function () {
    config()->set('patrowl.api_token', 'fake-token');

    $mockClient = new MockClient([
        CreateAssetRequest::class => MockResponse::make(['status' => 'success', 'message' => 'Asset created', 'warnings' => [], 'data' => [
            'id' => 1,
            'value' => 'new-asset.com',
            'criticality' => 1,
            'type' => 'domain',
            'description' => 'New Asset',
            'exposure' => 'external',
            'is_active' => true,
            'score' => 0,
            'protection' => ['status' => 'unprotected', 'availability' => 'available'],
            'created_by' => 'test',
            'score_level' => 0,
            'ip_state' => 'running',
            'liveness' => 'up',
            'has_webservers' => false,
        ]], 201),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    $data = new CreateAssetData(
        value: 'new-asset.com',
        organization: 1,
        description: 'New Asset',
    );

    $asset = LaravelPatrowl::assets()->create($data);

    $mockClient->assertSent(function (CreateAssetRequest $request) {
        return $request->body()->all()['organization'] === 1;
    });

    expect($asset)
        ->toBeInstanceOf(AssetData::class)
        ->id->toBe(1)
        ->value->toBe('new-asset.com');
});

it('can create an asset with default organization id', function () {
    config()->set('patrowl.api_token', 'fake-token');
    config()->set('patrowl.default_organization_id', 456);

    $mockClient = new MockClient([
        CreateAssetRequest::class => MockResponse::make(['status' => 'success', 'message' => 'Asset created', 'warnings' => [], 'data' => [
            'id' => 1,
            'value' => 'new-asset.com',
            'criticality' => 1,
            'type' => 'domain',
            'description' => 'New Asset',
            'exposure' => 'external',
            'is_active' => true,
            'score' => 0,
            'protection' => ['status' => 'unprotected', 'availability' => 'available'],
            'created_by' => 'test',
            'score_level' => 0,
            'ip_state' => 'running',
            'liveness' => 'up',
            'has_webservers' => false,
        ]], 201),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    $data = new CreateAssetData(
        value: 'new-asset.com',
        description: 'New Asset',
    );

    LaravelPatrowl::assets()->create($data);

    $mockClient->assertSent(function (CreateAssetRequest $request) {
        return $request->body()->all()['organization'] === 456;
    });
});

it('can get an asset', function () {
    config()->set('patrowl.api_token', 'fake-token');

    $mockClient = new MockClient([
        GetAssetRequest::class => MockResponse::make([
            'id' => 1,
            'value' => 'asset.com',
            'criticality' => 1,
            'type' => 'domain',
            'description' => 'Asset',
            'exposure' => 'external',
            'is_active' => true,
            'score' => 0,
            'protection' => ['status' => 'unprotected', 'availability' => 'available'],
            'created_by' => 'test',
            'score_level' => 0,
            'ip_state' => 'running',
            'liveness' => 'up',
            'has_webservers' => false,
            'asset_owners' => [
                [
                    'id' => 1,
                    'email' => 'test@example.com',
                ],
            ],
            'groups' => [
                [
                    'id' => 1,
                    'title' => 'Group 1',
                    'description' => 'Description 1',
                ],
            ],
            'www_related_domain' => [
                'id' => 1,
                'value' => 'sub.asset.com',
                'protection' => ['status' => 'unprotected', 'availability' => 'available'],
                'outside_business_hours' => 0,
            ],
        ]),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    $asset = LaravelPatrowl::assets()->get(1);

    expect($asset)
        ->toBeInstanceOf(AssetData::class)
        ->groups->toBeArray()
        ->and($asset->groups[0])->toBeInstanceOf(AssetGroupLiteData::class)
        ->and($asset->groups[0]->title)->toBe('Group 1')
        ->and($asset->asset_owners)->toBeArray()
        ->and($asset->asset_owners[0])->toBeInstanceOf(AssetOwnerData::class)
        ->and($asset->asset_owners[0]->email)->toBe('test@example.com')
        ->and($asset->www_related_domain)->toBeInstanceOf(DomainLiteData::class)
        ->and($asset->www_related_domain->value)->toBe('sub.asset.com')
        ->and($asset->www_related_domain->outside_business_hours->value)->toBe(0);
});

it('returns null liveness when the API does not send it', function () {
    config()->set('patrowl.api_token', 'fake-token');

    // Create custom mock response without liveness key
    $data = getFakeAssetData();
    unset($data['liveness']);

    $mockClient = new MockClient([
        GetAssetRequest::class => MockResponse::make($data),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    $asset = LaravelPatrowl::assets()->get(1);

    expect($asset)
        ->toBeInstanceOf(AssetData::class)
        ->liveness->toBeNull();
});

it('can get assets', function () {
    config()->set('patrowl.api_token', 'fake-token');

    $mockClient = new MockClient([
        GetAssetsRequest::class => MockResponse::make([
            'count' => 1,
            'next' => null,
            'previous' => null,
            'results' => [
                [
                    'id' => 1,
                    'value' => 'asset.com',
                ],
            ],
        ], 200),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    $assets = iterator_to_array(LaravelPatrowl::assets()->all()->items());

    expect($assets)->toHaveCount(1)
        ->and($assets[0])->toBeInstanceOf(AssetInListData::class)
        ->and($assets[0]->id)->toBe(1);
});

it('does not send organization id when getting assets even if default organization id is configured', function () {
    config()->set('patrowl.api_token', 'fake-token');
    config()->set('patrowl.default_organization_id', 456);

    $mockClient = new MockClient([
        GetAssetsRequest::class => MockResponse::make([
            'count' => 0,
            'next' => null,
            'previous' => null,
            'results' => [],
        ], 200),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    iterator_to_array(LaravelPatrowl::assets()->all()->items());

    $mockClient->assertSent(function (GetAssetsRequest $request) {
        return $request->query()->all() === ['limit' => 100, 'page' => 1];
    });
});

it('can get assets with default limit', function () {
    config()->set('patrowl.api_token', 'fake-token');
    config()->set('patrowl.default_organization_id', null);
    config()->set('patrowl.limit', 50);

    $mockClient = new MockClient([
        GetAssetsRequest::class => MockResponse::make([
            'count' => 0,
            'next' => null,
            'previous' => null,
            'results' => [],
        ], 200),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    iterator_to_array(LaravelPatrowl::assets()->all()->items());

    $mockClient->assertSent(function (GetAssetsRequest $request) {
        return $request->query()->all() === ['limit' => 50, 'page' => 1];
    });
});

it('can add a tag to an asset', function () {
    config()->set('patrowl.api_token', 'fake-token');

    $mockClient = new MockClient([
        AddTagToAssetRequest::class => MockResponse::make([], 200),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    $data = new AddTagToAssetData(
        value: 'my-tag',
        organization: 1
    );

    $response = LaravelPatrowl::assets()->addTag(1, $data);

    $mockClient->assertSent(function (AddTagToAssetRequest $request) {
        return $request->resolveEndpoint() === '/tags/' &&
               $request->body()->all() === ['value' => 'my-tag', 'organization' => 1, 'asset_ids' => [1]];
    });

    expect($response)->toBeInstanceOf(Response::class);
    expect($response->status())->toBe(200);
});

it('can add a tag to an asset with default organization id', function () {
    config()->set('patrowl.api_token', 'fake-token');
    config()->set('patrowl.default_organization_id', 456);

    $mockClient = new MockClient([
        AddTagToAssetRequest::class => MockResponse::make([], 200),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    $data = new AddTagToAssetData(
        value: 'my-tag'
    );

    $response = LaravelPatrowl::assets()->addTag(1, $data);

    $mockClient->assertSent(function (AddTagToAssetRequest $request) {
        return $request->body()->all() === ['value' => 'my-tag', 'organization' => 456, 'asset_ids' => [1]];
    });

    expect($response)->toBeInstanceOf(Response::class);
    expect($response->status())->toBe(200);
});

it('uses the connector default organization id instead of the laravel config', function () {
    config()->set('patrowl.default_organization_id', 456);

    $mockClient = new MockClient([
        CreateAssetRequest::class => MockResponse::make(['status' => 'success', 'message' => 'Asset created', 'warnings' => [], 'data' => getFakeAssetData()], 201),
    ]);

    $connector = new Xternalsoft\LaravelPatrowl\LaravelPatrowl(apiToken: 'fake-token', baseUrl: 'https://patrowl.test', defaultOrganizationId: 789);
    $connector->withMockClient($mockClient);

    $connector->assets()->create(new CreateAssetData(value: 'asset.com'));

    $mockClient->assertSent(fn (CreateAssetRequest $request) => $request->body()->all()['organization'] === 789);
});

it('sends the create asset payload expected by the api', function () {
    $mockClient = new MockClient([
        CreateAssetRequest::class => MockResponse::make(['status' => 'success', 'message' => 'Asset created', 'warnings' => [], 'data' => getFakeAssetData()], 201),
    ]);

    $connector = new Xternalsoft\LaravelPatrowl\LaravelPatrowl(apiToken: 'fake-token', baseUrl: 'https://patrowl.test', defaultOrganizationId: 1);
    $connector->withMockClient($mockClient);

    $connector->assets()->create(new CreateAssetData(value: 'asset.com', tags: [5], teams: [7]));

    // org_id and suborganizations are rejected by the API ("This field is not supported.")
    $mockClient->assertSent(function (CreateAssetRequest $request) {
        $body = $request->body()->all();
        ksort($body);

        return $body === ['organization' => 1, 'tags' => [5], 'teams' => [7], 'value' => 'asset.com'];
    });
});

function fakeTargetTagsResponse(array $tags): MockResponse
{
    return MockResponse::make(['results' => $tags, 'next' => null], 200);
}

it('moves an asset, reusing existing tags and creating the missing ones', function () {
    config()->set('patrowl.api_token', 'fake-token');

    $mockClient = new MockClient([
        GetAssetRequest::class => MockResponse::make(getFakeAssetData([
            'id' => 10,
            'asset_owners' => [['id' => 7, 'email' => 'o@x.io']],
            'asset_tags' => [
                ['id' => 1, 'value' => 'prod', 'organization' => 1],
                ['id' => 2, 'value' => 'legacy', 'organization' => 1],
            ],
        ]), 200),
        Xternalsoft\LaravelPatrowl\Requests\AssetTags\GetTagsRequest::class => fakeTargetTagsResponse([
            ['id' => 50, 'value' => 'prod', 'organization' => 2],
        ]),
        CreateAssetRequest::class => MockResponse::make(['data' => getFakeAssetData(['id' => 99])], 201),
        AddTagToAssetRequest::class => MockResponse::make([], 201),
        DeleteAssetRequest::class => MockResponse::make([], 204),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    $result = LaravelPatrowl::assets()->move(10, 2);

    expect($result->asset->id)->toBe(99)
        ->and($result->createdTags)->toBe(['legacy'])
        ->and($result->failedTags)->toBe([])
        ->and($result->sourceDeleted)->toBeTrue()
        ->and($result->sourceOwners[0]->email)->toBe('o@x.io');

    $mockClient->assertSent(fn (Saloon\Http\PendingRequest|Saloon\Http\Request $request) => $request instanceof CreateAssetRequest
        && $request->body()->all()['organization'] === 2
        && $request->body()->all()['tags'] === [50]);
    $mockClient->assertSent(fn ($request) => $request instanceof AddTagToAssetRequest
        && $request->body()->all()['value'] === 'legacy'
        && $request->body()->all()['asset_ids'] === [99]);
    $mockClient->assertSent(DeleteAssetRequest::class);
});

it('keeps the source asset when the target already has it', function () {
    config()->set('patrowl.api_token', 'fake-token');

    $mockClient = new MockClient([
        GetAssetRequest::class => MockResponse::make(getFakeAssetData(['id' => 10]), 200),
        Xternalsoft\LaravelPatrowl\Requests\AssetTags\GetTagsRequest::class => fakeTargetTagsResponse([]),
        CreateAssetRequest::class => MockResponse::make(['data' => ['id' => 1]], 208),
        DeleteAssetRequest::class => MockResponse::make([], 204),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    expect(fn () => LaravelPatrowl::assets()->move(10, 2))->toThrow(AssetAlreadyExistsException::class);
    $mockClient->assertNotSent(DeleteAssetRequest::class);
});

it('reports failed tag creations and can keep the source asset', function () {
    config()->set('patrowl.api_token', 'fake-token');

    $mockClient = new MockClient([
        GetAssetRequest::class => MockResponse::make(getFakeAssetData([
            'id' => 10,
            'asset_tags' => [['id' => 2, 'value' => 'legacy', 'organization' => 1]],
        ]), 200),
        Xternalsoft\LaravelPatrowl\Requests\AssetTags\GetTagsRequest::class => fakeTargetTagsResponse([]),
        CreateAssetRequest::class => MockResponse::make(['data' => getFakeAssetData(['id' => 99])], 201),
        AddTagToAssetRequest::class => MockResponse::make([], 400),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    $result = LaravelPatrowl::assets()->move(10, 2, deleteSource: false);

    expect($result->failedTags)->toBe(['legacy'])
        ->and($result->createdTags)->toBe([])
        ->and($result->sourceDeleted)->toBeFalse();
    $mockClient->assertNotSent(DeleteAssetRequest::class);
});

it('restores the EASM status of the source on the moved asset', function () {
    config()->set('patrowl.api_token', 'fake-token');

    $mockClient = new MockClient([
        GetAssetRequest::class => MockResponse::make(getFakeAssetData(['id' => 10, 'protection' => ['status' => 'easm', 'availability' => 'available']])),
        Xternalsoft\LaravelPatrowl\Requests\AssetTags\GetTagsRequest::class => fakeTargetTagsResponse([]),
        CreateAssetRequest::class => MockResponse::make(['data' => getFakeAssetData(['id' => 99])], 201),
        UpdateAssetProtectionRequest::class => MockResponse::make(['status' => 'success']),
        DeleteAssetRequest::class => MockResponse::make([], 204),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    $result = LaravelPatrowl::assets()->move(10, 2);

    expect($result->protectionApplied)->toBeTrue()
        ->and($result->asset->protection->status)->toBe('easm')
        ->and($result->sourceDeleted)->toBeTrue();
    $mockClient->assertSent(fn ($request) => $request instanceof UpdateAssetProtectionRequest
        && $request->resolveEndpoint() === '/assets/99/protection/'
        && $request->body()->all() === ['protection' => 'easm']
        && $request->query()->all() === ['org_id' => 2]);
});

it('keeps the source asset when its protection cannot be restored', function () {
    config()->set('patrowl.api_token', 'fake-token');

    $mockClient = new MockClient([
        GetAssetRequest::class => MockResponse::make(getFakeAssetData(['id' => 10, 'protection' => ['status' => 'easm', 'availability' => 'available']])),
        Xternalsoft\LaravelPatrowl\Requests\AssetTags\GetTagsRequest::class => fakeTargetTagsResponse([]),
        CreateAssetRequest::class => MockResponse::make(['data' => getFakeAssetData(['id' => 99])], 201),
        UpdateAssetProtectionRequest::class => MockResponse::make(['status' => 'error', 'message' => 'No credit left'], 422),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    $result = LaravelPatrowl::assets()->move(10, 2);

    expect($result->protectionApplied)->toBeFalse()
        ->and($result->asset->protection->status)->toBe('unprotected')
        ->and($result->sourceDeleted)->toBeFalse();
    $mockClient->assertNotSent(DeleteAssetRequest::class);
});

it('merges into the existing asset without lowering its protection', function (string $sourceStatus, string $targetStatus, ?bool $applied) {
    config()->set('patrowl.api_token', 'fake-token');

    $mockClient = new MockClient([
        '*/assets/10/' => MockResponse::make(getFakeAssetData([
            'id' => 10,
            'organization' => 1,
            'protection' => ['status' => $sourceStatus, 'availability' => 'available'],
            'asset_tags' => [
                ['id' => 1, 'value' => 'prod', 'organization' => 1],
                ['id' => 2, 'value' => 'web', 'organization' => 1],
                ['id' => 3, 'value' => 'legacy', 'organization' => 1],
            ],
        ])),
        '*/assets/99/' => MockResponse::make(getFakeAssetData([
            'id' => 99,
            'organization' => 2,
            'protection' => ['status' => $targetStatus, 'availability' => 'available'],
            'asset_tags' => [['id' => 50, 'value' => 'prod', 'organization' => 2]],
        ])),
        Xternalsoft\LaravelPatrowl\Requests\AssetTags\GetTagsRequest::class => fakeTargetTagsResponse([
            ['id' => 50, 'value' => 'prod', 'organization' => 2],
            ['id' => 51, 'value' => 'web', 'organization' => 2],
        ]),
        CreateAssetRequest::class => MockResponse::make(['data' => ['id' => 99]], 208),
        BulkAssociateTagsRequest::class => MockResponse::make([]),
        AddTagToAssetRequest::class => MockResponse::make([], 201),
        UpdateAssetProtectionRequest::class => MockResponse::make(['status' => 'success']),
        DeleteAssetRequest::class => MockResponse::make([], 204),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    $result = LaravelPatrowl::assets()->move(10, 2, mergeIfExists: true);

    expect($result)->merged->toBeTrue()->protectionApplied->toBe($applied)->sourceDeleted->toBeTrue()->createdTags->toBe(['legacy'])
        ->and($result->asset->id)->toBe(99);
    $mockClient->assertSent(fn ($request) => $request instanceof BulkAssociateTagsRequest && $request->body()->all()['tag_ids'] === [51]);
    $applied === null
        ? $mockClient->assertNotSent(UpdateAssetProtectionRequest::class)
        : $mockClient->assertSent(UpdateAssetProtectionRequest::class);
})->with([
    'unprotected target' => ['easm', 'unprotected', true],
    'upgrade to pentested' => ['pentested', 'easm', true],
    'never lowered' => ['easm', 'pentested', null],
]);

it('never merges an asset into itself', function () {
    config()->set('patrowl.api_token', 'fake-token');

    $mockClient = new MockClient([
        GetAssetRequest::class => MockResponse::make(getFakeAssetData(['id' => 10, 'organization' => 2])),
        Xternalsoft\LaravelPatrowl\Requests\AssetTags\GetTagsRequest::class => fakeTargetTagsResponse([]),
        CreateAssetRequest::class => MockResponse::make(['data' => ['id' => 10]], 208),
    ]);

    LaravelPatrowl::withMockClient($mockClient);

    expect(fn () => LaravelPatrowl::assets()->move(10, 2, mergeIfExists: true))->toThrow(AssetAlreadyExistsException::class);
    $mockClient->assertNotSent(DeleteAssetRequest::class);
});
