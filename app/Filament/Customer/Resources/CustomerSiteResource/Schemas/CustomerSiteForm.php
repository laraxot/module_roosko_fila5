<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Customer\Resources\CustomerSiteResource\Schemas;

use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Modules\Geo\Filament\Resources\AddressResource\Schemas\AddressForm;
use Modules\Roosko\Actions\GetCustomerOperatorIdsAction;
use Modules\Roosko\Actions\NormalizeRentriSiteNumberAction;
use Modules\Roosko\Enums\SiteChangeFieldEnum;
use Modules\Waste\Models\Operator;
use Modules\Xot\Filament\Resources\Schemas\XotBaseResourceForm;

/**
 * Cantiere del cliente: nome, numero di iscrizione RENTRI dell'unita' locale, attivo, indirizzo
 * (Address di Geo tramite HasAddress, come il form di Waste).
 *
 * Numero RENTRI e stato attivo si scelgono solo alla creazione. Dopo, il cliente li propone con
 * «Proponi modifica» e li cambia l'impianto approvando (decisione base#16, story 08): nel form di
 * modifica non ci sono e EditCustomerSite li scarta comunque lato server.
 *
 * Il soggetto si sceglie solo in creazione e solo se il cliente ne ha piu' d'uno, fra i suoi;
 * con un solo soggetto il campo non c'e' e lo assegna il server (CreateCustomerSite).
 */
class CustomerSiteForm extends XotBaseResourceForm
{
    /**
     * @return array<string, Component>
     */
    public function getFormSchema(): array
    {
        $addressSchema = app(AddressForm::class)->getFormSchema();
        unset($addressSchema['name'], $addressSchema['is_primary']);

        return [
            'operator_id' => Select::make('operator_id')
                ->options(static fn (): array => self::operatorOptions())
                ->visible(static fn (string $operation): bool => $operation === 'create' && \count(self::operatorOptions()) > 1)
                ->required(),
            'name' => TextInput::make('name')->required()->maxLength(255),
            'rentri_site_number' => TextInput::make('rentri_site_number')
                ->maxLength(NormalizeRentriSiteNumberAction::MAX_LENGTH)
                ->visibleOn('create')
                ->regex(NormalizeRentriSiteNumberAction::INPUT_PATTERN)
                ->validationMessages(['regex' => self::invalidRentriMessage()])
                ->dehydrateStateUsing(static fn (?string $state): ?string => app(NormalizeRentriSiteNumberAction::class)->execute($state)),
            'is_active' => Toggle::make('is_active')->default(true)->visibleOn('create'),
            'address' => Section::make('address')
                ->relationship('address')
                ->mutateRelationshipDataBeforeCreateUsing(static fn (array $data): array => [...$data, 'is_primary' => true])
                ->schema($addressSchema)
                ->columns(2)
                ->columnSpanFull(),
        ];
    }

    private static function invalidRentriMessage(): string
    {
        $message = __('roosko::propose_site_change_header.invalid_rentri_number');

        return \is_string($message) ? $message : 'invalid_rentri_number';
    }

    /**
     * Campi che dopo la creazione si cambiano solo con una proposta approvata dall'impianto.
     *
     * @return list<string>
     */
    public static function approvalOnlyFields(): array
    {
        return array_map(static fn (SiteChangeFieldEnum $field): string => $field->value, SiteChangeFieldEnum::cases());
    }

    /**
     * Soggetti del cliente corrente: id => ragione sociale.
     *
     * @return array<int, string>
     */
    private static function operatorOptions(): array
    {
        $operatorIds = app(GetCustomerOperatorIdsAction::class)->execute(Filament::getTenant());

        $options = [];
        foreach (Operator::query()->whereIn('id', $operatorIds)->orderBy('business_name')->get(['id', 'business_name']) as $operator) {
            $options[$operator->id] = $operator->business_name;
        }

        return $options;
    }
}
