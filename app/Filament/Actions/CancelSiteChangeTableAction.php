<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Actions;

use Modules\Roosko\Actions\CancelSiteChangeRequestAction;
use Modules\Roosko\Filament\Actions\Concerns\NotifiesDomainErrors;
use Modules\Roosko\Filament\Actions\Concerns\TranslatesAction;
use Modules\Roosko\Models\SiteChangeRequest;
use Modules\Xot\Contracts\UserContract;
use Modules\Xot\Filament\Actions\XotBaseAction;
use Webmozart\Assert\Assert;

/**
 * Il cliente ritira una propria proposta ancora in attesa (CancelSiteChangeRequestAction).
 *
 * Abilita' `cancel` di SiteChangeRequestPolicy. Testi: `cancel_site_change_table.php`.
 */
class CancelSiteChangeTableAction extends XotBaseAction
{
    use NotifiesDomainErrors;
    use TranslatesAction;

    public static function getDefaultName(): ?string
    {
        return 'cancel';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->icon('heroicon-o-arrow-uturn-left')
            ->color('gray')
            ->requiresConfirmation()
            ->authorize('cancel')
            ->modalHeading(static fn (): string => static::transAction('modal_heading'))
            ->modalDescription(static fn (SiteChangeRequest $record): string => static::transAction('modal_description', ['changes' => $record->summary()]))
            ->action(function (SiteChangeRequest $record): void {
                $this->runDomainAction(
                    static function () use ($record): SiteChangeRequest {
                        $user = auth()->user();
                        Assert::isInstanceOf($user, UserContract::class);

                        return app(CancelSiteChangeRequestAction::class)->execute($record, $user);
                    },
                    static::transAction('success'),
                );
            });
    }
}
