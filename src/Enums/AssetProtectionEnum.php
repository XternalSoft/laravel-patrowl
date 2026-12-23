<?php

declare(strict_types=1);

namespace Xternalsoft\LaravelPatrowl\Enums;

enum AssetProtectionEnum: string
{
    case UNPROTECTED = 'unprotected';
    case EASM = 'easm';
    case PENTESTED = 'pentested';
}
