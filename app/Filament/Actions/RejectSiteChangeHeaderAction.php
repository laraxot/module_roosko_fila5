<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Actions;

use Filament\Forms\Components\Textarea;
use Modules\Roosko\Actions\RejectSiteChangeRequestAction;
use Modules\Roosko\Filament\Actions\Concerns\NotifiesDomainErrors;
use Modules\Roosko\Filament\Actions\Concerns\TranslatesAction;
use Modules\Roosko\Models\SiteChangeRequest;
use Modules\Xot\Actions\Cast\SafeStringCastAction;
use Modules\Xot\Contracts\UserContract;
use Modules\Xot\Filament\Actions\XotBaseAction;
use Webmozart\Assert\Assert;

/**
 * Respinge una proposta del cliente (RejectSiteChangeRequestAction) con un motivo obbligatorio, che
 * il cliente legge nella notifica e nello storico del cantiere.
 *
 * Abilita' `reject` di SiteChangeRequestPolicy. Testi: `reject_site_change_header.php`.
 */
class RejectSiteChangeHeaderAction extends XotBaseAction
{
    use NotifiesDomainErrors;
    use TranslatesAction;

    public static function getDefaultName(): ?string
    {
        return 'reject';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->icon('heroicon-o-x-circle')
            ->color('danger')
            ->authorize('reject')
            ->modalHeading(static fn (SiteChangeRequest $record): string => static::transAction('modal_heading', ['site' => $record->site->name ?? '']))
            ->modalDescription(static fn (SiteChangeRequest $record): string => static::transAction('modal_description', ['changes' => $record->summary()]))
            ->modalSubmitActionLabel(static::transAction('submit'))
            ->schema([
                'reason' => Textarea::make('reason')
                    ->required()
                    ->maxLength(1000)
                    ->rows(3),
            ])
            ->action(function (array $data, SiteChangeRequest $record): void {
                $this->runDomainAction(
                    static function () use ($record, $data): SiteChangeRequest {
                        $user = auth()->user();
                        Assert::isInstanceOf($user, UserContract::class);

                        return app(RejectSiteChangeRequestAction::class)->execute($record, $user, SafeStringCastAction::cast($data['reason'] ?? ''));
                    },
                    static::transAction('success', ['site' => $record->site->name ?? '']),
                );
            });
    }
}
