<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Resources\SiteChangeRequestResource\Pages;

use Modules\Roosko\Filament\Resources\SiteChangeRequestResource;
use Modules\Xot\Filament\Resources\Pages\XotBaseListRecords;

class ListSiteChangeRequests extends XotBaseListRecords
{
    protected static string $resource = SiteChangeRequestResource::class;
}
