<?php

declare(strict_types=1);

namespace Xternalsoft\LaravelPatrowl\Requests\Assets;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody as HasJsonBodyTrait;
use Xternalsoft\LaravelPatrowl\Enums\AssetOutsideBusinessHoursEnum;
use Xternalsoft\LaravelPatrowl\Enums\AssetProtectionEnum;
use Xternalsoft\LaravelPatrowl\Requests\Concerns\HasOrganizationContext;

final class UpdateAssetProtectionRequest extends Request implements HasBody
{
    use HasJsonBodyTrait;
    use HasOrganizationContext;

    protected Method $method = Method::PATCH;

    public function __construct(
        protected int $id,
        protected AssetProtectionEnum $protection,
        protected ?AssetOutsideBusinessHoursEnum $outsideBusinessHours = null,
        protected ?int $orgId = null
    ) {}

    public function resolveEndpoint(): string
    {
        return "/assets/{$this->id}/protection/";
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultQuery(): array
    {
        return $this->mergeOrganizationId([], $this->orgId, 'org_id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return array_filter([
            'protection' => $this->protection->value,
            'outside_business_hours' => $this->outsideBusinessHours?->value,
        ], fn (mixed $value): bool => $value !== null);
    }
}
