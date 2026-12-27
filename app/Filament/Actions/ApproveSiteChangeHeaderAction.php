<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Actions;

use Modules\Roosko\Actions\ApproveSiteChangeRequestAction;
use Modules\Roosko\Actions\IsSiteRegistrationLockedAction;
use Modules\Roosko\Enums\SiteChangeFieldEnum;
use Modules\Roosko\Filament\Actions\Concerns\NotifiesDomainErrors;
use Modules\Roosko\Filament\Actions\Concerns\TranslatesAction;
use Modules\Roosko\Models\SiteChangeRequest;
use Modules\Waste\Models\OperatorSite;
use Modules\Xot\Contracts\UserContract;
use Modules\Xot\Filament\Actions\XotBaseAction;
use Webmozart\Assert\Assert;

/**
 * Approva una proposta del cliente (ApproveSiteChangeRequestAction): il cantiere prende i valori
 * proposti. Conferma con il riepilogo; se il numero RENTRI cambia su un cantiere gia' indicato da
 * FIR, il modale lo dice (i FIR gia' emessi restano col numero vecchio).
 *
 * Abilita' `approve` di SiteChangeRequestPolicy. Testi: `approve_site_change_header.php`.
 * Sia in testata (pagina della proposta) sia come azione di riga.
 */
class ApproveSiteChangeHeaderAction extends XotBaseAction
{
    use NotifiesDomainErrors;
    use TranslatesAction;

    public static function getDefaultName(): ?string
    {
        return 'approve';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->icon('heroicon-o-check-circle')
            ->color('success')
            ->requiresConfirmation()
            ->authorize('approve')
            ->modalIcon('heroicon-o-check-circle')
            ->modalHeading(static fn (SiteChangeRequest $record): string => static::transAction('modal_heading', ['site' => $record->site->name ?? '']))
            ->modalDescription(static fn (SiteChangeRequest $record): string => self::description($record))
            ->modalSubmitActionLabel(static::transAction('submit'))
            ->action(function (SiteChangeRequest $record): void {
                $this->runDomainAction(
                    static function () use ($record): SiteChangeRequest {
                        $user = auth()->user();
                        Assert::isInstanceOf($user, UserContract::class);

                        return app(ApproveSiteChangeRequestAction::class)->execute($record, $user);
                    },
                    static::transAction('success', ['site' => $record->site->name ?? '']),
                );
            });
    }

    private static function description(SiteChangeRequest $record): string
    {
        $text = static::transAction('modal_description', ['changes' => $record->summary()]);
        $site = $record->site;
        if ($site instanceof OperatorSite
            && \in_array(SiteChangeFieldEnum::RENTRI_SITE_NUMBER, $record->fields(), true)
            && app(IsSiteRegistrationLockedAction::class)->execute($site)) {
            $text .= ' '.static::transAction('fir_warning');
        }

        return $text;
    }
}
