<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Actions;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\Facades\Gate;
use Modules\Roosko\Actions\NormalizeRentriSiteNumberAction;
use Modules\Roosko\Actions\RequestSiteChangeAction;
use Modules\Roosko\Enums\SiteChangeFieldEnum;
use Modules\Roosko\Enums\SiteChangeRequestStatusEnum;
use Modules\Roosko\Filament\Actions\Concerns\NotifiesDomainErrors;
use Modules\Roosko\Filament\Actions\Concerns\TranslatesAction;
use Modules\Roosko\Models\SiteChangeRequest;
use Modules\Waste\Models\OperatorSite;
use Modules\Xot\Actions\Cast\SafeBooleanCastAction;
use Modules\Xot\Actions\Cast\SafeNullableStringCastAction;
use Modules\Xot\Contracts\UserContract;
use Modules\Xot\Filament\Actions\XotBaseAction;
use Webmozart\Assert\Assert;

/**
 * «Proponi modifica» sul cantiere del cliente (RequestSiteChangeAction): numero RENTRI e stato
 * attivo non si modificano piu' direttamente (base#16), si propongono all'impianto, che decide.
 * Il form parte dai valori attuali (ripetuti nel testo d'aiuto). Con una proposta gia' in attesa
 * il bottone resta visibile ma spento, col perche' nel tooltip.
 *
 * Abilita' `create` di SiteChangeRequestPolicy. Etichetta: `customer_site.actions.propose_change`;
 * testi: `propose_site_change_header.php`.
 */
class ProposeSiteChangeHeaderAction extends XotBaseAction
{
    use NotifiesDomainErrors;
    use TranslatesAction;

    public static function getDefaultName(): ?string
    {
        return 'propose_change';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->icon('heroicon-o-pencil-square')
            ->color('primary')
            ->visible(static fn (): bool => Gate::allows('create', SiteChangeRequest::class))
            ->disabled(static fn (OperatorSite $record): bool => self::hasPending($record))
            ->tooltip(static fn (OperatorSite $record): ?string => self::hasPending($record) ? static::transAction('pending_tooltip') : null)
            ->modalHeading(static fn (OperatorSite $record): string => static::transAction('modal_heading', ['site' => $record->name]))
            ->modalDescription(static fn (): string => static::transAction('modal_description'))
            ->modalSubmitActionLabel(static::transAction('submit'))
            ->fillForm(static fn (OperatorSite $record): array => [
                'rentri_site_number' => $record->rentri_site_number,
                'is_active' => $record->is_active,
            ])
            ->schema([
                'rentri_site_number' => TextInput::make('rentri_site_number')
                    ->maxLength(NormalizeRentriSiteNumberAction::MAX_LENGTH)
                    ->helperText(static fn (OperatorSite $record): string => static::transAction('current', ['value' => SiteChangeFieldEnum::RENTRI_SITE_NUMBER->display($record->rentri_site_number)]))
                    ->regex(NormalizeRentriSiteNumberAction::INPUT_PATTERN)
                    ->validationMessages(['regex' => static::transAction('invalid_rentri_number')]),
                'is_active' => Toggle::make('is_active')
                    ->helperText(static fn (OperatorSite $record): string => static::transAction('current', ['value' => SiteChangeFieldEnum::IS_ACTIVE->display($record->is_active)])),
                'request_note' => Textarea::make('request_note')
                    ->maxLength(1000)
                    ->rows(3),
            ])
            ->action(function (array $data, OperatorSite $record): void {
                $this->runDomainAction(
                    static function () use ($record, $data): SiteChangeRequest {
                        $user = auth()->user();
                        Assert::isInstanceOf($user, UserContract::class);

                        return app(RequestSiteChangeAction::class)->execute(
                            $record,
                            $user,
                            [
                                SiteChangeFieldEnum::RENTRI_SITE_NUMBER->value => SafeNullableStringCastAction::cast($data['rentri_site_number'] ?? null),
                                SiteChangeFieldEnum::IS_ACTIVE->value => SafeBooleanCastAction::cast($data['is_active'] ?? false),
                            ],
                            SafeNullableStringCastAction::cast($data['request_note'] ?? null),
                        );
                    },
                    static::transAction('success'),
                );
            });
    }

    private static function hasPending(OperatorSite $site): bool
    {
        return SiteChangeRequest::query()
            ->where('operator_site_id', $site->id)
            ->where('status', SiteChangeRequestStatusEnum::PENDING->value)
            ->exists();
    }
}
