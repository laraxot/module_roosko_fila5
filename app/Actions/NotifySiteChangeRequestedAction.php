<?php

declare(strict_types=1);

namespace Modules\Roosko\Actions;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Collection;
use Modules\Roosko\Filament\Resources\SiteChangeRequestResource;
use Modules\Roosko\Models\SiteChangeRequest;
use Modules\User\Models\Permission;
use Modules\User\Models\User;
use Spatie\QueueableAction\QueueableAction;

/**
 * Campanella del personale che decide le proposte (permesso `site_change_request.decide`, ruoli
 * operativi in RooskoPermissionSeeder): nuova proposta di un cliente, con link alla proposta nel
 * pannello dell'impianto. Notifica nel database di Filament (`xra.disable_database_notifications=false`).
 */
class NotifySiteChangeRequestedAction
{
    use QueueableAction;

    public const string PERMISSION = 'site_change_request.decide';

    public function execute(SiteChangeRequest $request): void
    {
        $recipients = $this->recipients($request);
        if ($recipients->isEmpty()) {
            return;
        }

        $site = $request->site;
        $customer = $site?->operator->business_name ?? '';

        Notification::make()
            ->warning()
            ->icon('heroicon-o-clipboard-document-check')
            ->title(self::trans('requested.title', ['site' => $site->name ?? '#'.$request->operator_site_id, 'customer' => $customer]))
            ->body($request->summary())
            ->actions([
                Action::make('open')
                    ->label(self::trans('requested.open'))
                    ->url(SiteChangeRequestResource::getUrl('view', ['record' => $request->id], panel: 'roosko::admin'))
                    ->markAsRead(),
            ])
            ->sendToDatabase($recipients);
    }

    /**
     * @return Collection<int, User>
     */
    private function recipients(SiteChangeRequest $request): Collection
    {
        $permission = Permission::query()->where('name', self::PERMISSION)->where('guard_name', 'web')->first();
        if (! $permission instanceof Permission) {
            return new Collection;
        }

        return User::query()
            ->permission($permission)
            ->whereKeyNot($request->requested_by)
            ->get();
    }

    /**
     * @param  array<string, string>  $replace
     */
    public static function trans(string $key, array $replace = []): string
    {
        $text = __('roosko::site_change_notification.'.$key, $replace);

        return \is_string($text) ? $text : $key;
    }
}
