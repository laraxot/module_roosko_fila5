<?php

declare(strict_types=1);

namespace Modules\Roosko\Actions;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Modules\Roosko\Enums\SiteChangeRequestStatusEnum;
use Modules\Roosko\Filament\Customer\Resources\CustomerSiteResource;
use Modules\Roosko\Models\SiteChangeRequest;
use Spatie\QueueableAction\QueueableAction;

/**
 * Campanella del cliente che ha fatto la proposta: approvata (il cantiere e' aggiornato) o respinta
 * (con il motivo). Link al cantiere nell'area clienti, sul cliente a cui il cantiere appartiene.
 */
class NotifySiteChangeDecidedAction
{
    use QueueableAction;

    public function execute(SiteChangeRequest $request): void
    {
        $requester = $request->requester;
        if ($requester === null || ! \in_array($request->status, [SiteChangeRequestStatusEnum::APPROVED, SiteChangeRequestStatusEnum::REJECTED], true)) {
            return;
        }

        $approved = $request->status === SiteChangeRequestStatusEnum::APPROVED;
        $key = $approved ? 'approved' : 'rejected';
        $site = $request->site;
        $body = $request->summary();
        if (! $approved) {
            $body .= "\n".NotifySiteChangeRequestedAction::trans('rejected.reason', ['reason' => (string) $request->decision_reason]);
        }

        $notification = Notification::make()
            ->status($approved ? 'success' : 'danger')
            ->icon($approved ? 'heroicon-o-check-circle' : 'heroicon-o-x-circle')
            ->title(NotifySiteChangeRequestedAction::trans($key.'.title', ['site' => $site->name ?? '#'.$request->operator_site_id]))
            ->body($body);

        $tenant = $site?->operator->tenant;
        if ($site !== null && $tenant instanceof Model) {
            $notification->actions([
                Action::make('open')
                    ->label(NotifySiteChangeRequestedAction::trans('decided.open'))
                    ->url(CustomerSiteResource::getUrl('view', ['record' => $site->id], panel: 'roosko::customer', tenant: $tenant))
                    ->markAsRead(),
            ]);
        }

        $notification->sendToDatabase($requester);
    }
}
