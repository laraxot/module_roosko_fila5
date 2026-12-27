<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Customer\Resources;

use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Database\Eloquent\Builder;
use Modules\Roosko\Filament\Customer\Resources\CustomerSiteChangeRequestResource\Pages\ListCustomerSiteChangeRequests;
use Modules\Roosko\Models\SiteChangeRequest;
use Modules\Waste\Models\OperatorSite;
use Modules\Xot\Actions\Cast\SafeIntCastAction;

/**
 * Proposte di modifica del cliente sui suoi cantieri, con stato ed esito (story 08). Solo elenco:
 * la proposta nasce dalla pagina del cantiere («Proponi modifica»), si ritira dall'elenco finche' e'
 * in attesa (abilita' `cancel` della policy, solo per chi l'ha fatta).
 *
 * Scope: cantieri dei soggetti del cliente (insieme limitato, su un'altra connessione) → proposte.
 */
class CustomerSiteChangeRequestResource extends CustomerBaseResource
{
    protected static ?string $model = SiteChangeRequest::class;

    protected static ?string $slug = 'site-change-requests';

    #[\Override]
    public static function scopeToCustomer(Builder $query, array $operatorIds): Builder
    {
        $siteIds = $operatorIds === [] ? [] : array_values(array_map(
            SafeIntCastAction::cast(...),
            OperatorSite::query()->whereIn('operator_id', $operatorIds)->where('is_plant', false)->pluck('id')->all(),
        ));

        return $query->whereIn('operator_site_id', $siteIds);
    }

    #[\Override]
    protected static function getCustomerAbilities(): array
    {
        return ['viewAny'];
    }

    /**
     * @return array<class-string<RelationManager>>
     */
    #[\Override]
    public static function getRelations(): array
    {
        return [];
    }

    #[\Override]
    public static function getPages(): array
    {
        return [
            'index' => ListCustomerSiteChangeRequests::route('/'),
        ];
    }
}
