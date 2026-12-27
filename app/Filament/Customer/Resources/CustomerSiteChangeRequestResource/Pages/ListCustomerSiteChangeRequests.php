<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Customer\Resources\CustomerSiteChangeRequestResource\Pages;

use Modules\Roosko\Filament\Customer\Resources\CustomerSiteChangeRequestResource;
use Modules\Xot\Filament\Resources\Pages\XotBaseListRecords;

class ListCustomerSiteChangeRequests extends XotBaseListRecords
{
    protected static string $resource = CustomerSiteChangeRequestResource::class;
}
