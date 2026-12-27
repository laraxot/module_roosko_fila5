<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Resources;

use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Roosko\Filament\Resources\WasteLotResource\Pages\EditWasteLot;
use Modules\Roosko\Filament\Resources\WasteLotResource\Pages\ListWasteLots;
use Modules\Roosko\Filament\Resources\WasteLotResource\Pages\ViewWasteLot;
use Modules\Roosko\Models\WasteLot;
use Modules\Xot\Filament\Resources\XotBaseResource;

class WasteLotResource extends XotBaseResource
{
    protected static ?string $model = WasteLot::class;

    /**
     * Ricerca globale per codice del conferimento d'origine o per lotto e dichiarazione End of Waste. Il codice
     * dell'unità che contiene il lotto si cerca nella risorsa delle unità (Warehouse): una condizione sull'unità da qui
     * sarebbe una subquery fra moduli, impossibile con database separati.
     *
     * @return list<string>
     */
    #[\Override]
    public static function getGloballySearchableAttributes(): array
    {
        return ['delivery.code', 'eow_batch_code', 'eow_declaration_number'];
    }

    /**
     * Il lotto non ha un codice suo: in piazzale si chiama con il codice dell'unità che lo contiene, come nella colonna
     * «Unità» dell'elenco.
     */
    #[\Override]
    public static function getGlobalSearchResultTitle(Model $record): string
    {
        if (! $record instanceof WasteLot) {
            return static::getModelLabel();
        }

        return $record->stockUnit->code ?? static::trans('global_search.title', params: ['id' => $record->id]);
    }

    /**
     * @return Builder<Model>
     */
    #[\Override]
    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with(['stockUnit', 'ewcCode', 'delivery']);
    }

    /**
     * @return array<string, string>
     */
    #[\Override]
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        if (! $record instanceof WasteLot) {
            return [];
        }

        return static::globalSearchDetails([
            'ewc_code' => $record->ewcCode->display_code,
            'delivery_code' => $record->delivery?->code,
            'classification' => $record->classification,
        ]);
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
            'index' => ListWasteLots::route('/'),
            'view' => ViewWasteLot::route('/{record}'),
            'edit' => EditWasteLot::route('/{record}/edit'),
        ];
    }
}
