<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Resources\SiteChangeRequestResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Modules\Roosko\Filament\Actions\ApproveSiteChangeHeaderAction;
use Modules\Roosko\Filament\Actions\RejectSiteChangeHeaderAction;
use Modules\Roosko\Filament\Resources\SiteChangeRequestResource;
use Modules\Xot\Filament\Resources\Pages\XotBaseViewRecord;

class ViewSiteChangeRequest extends XotBaseViewRecord
{
    protected static string $resource = SiteChangeRequestResource::class;

    /**
     * @return array<string, Action|ActionGroup>
     */
    #[\Override]
    protected function getHeaderActions(): array
    {
        return [
            ...parent::getHeaderActions(),
            'reject' => RejectSiteChangeHeaderAction::make(),
            'approve' => ApproveSiteChangeHeaderAction::make(),
        ];
    }
}
