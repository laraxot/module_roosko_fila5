<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Resources;

use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Roosko\Filament\Resources\DeliveryResource\Pages\EditDelivery;
use Modules\Roosko\Filament\Resources\DeliveryResource\Pages\ListDeliveries;
use Modules\Roosko\Filament\Resources\DeliveryResource\Pages\ViewDelivery;
use Modules\Roosko\Filament\Resources\DeliveryResource\RelationManagers\WasteLotsRelationManager;
use Modules\Roosko\Models\Delivery;
use Modules\Xot\Filament\Resources\XotBaseResource;

class DeliveryResource extends XotBaseResource
{
    protected static ?string $model = Delivery::class;

    /**
     * Ricerca globale per codice del conferimento. Il numero del FIR si cerca nella risorsa dei formulari (Waste):
     * una condizione sul FIR da qui sarebbe una subquery fra moduli, impossibile con database separati.
     */
    protected static ?string $recordTitleAttribute = 'code';

    /**
     * @return Builder<Model>
     */
    #[\Override]
    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with(['fir.producer']);
    }

    /**
     * @return array<string, string>
     */
    #[\Override]
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        if (! $record instanceof Delivery) {
            return [];
        }

        return static::globalSearchDetails([
            'fir_number' => $record->fir->number,
            'producer' => $record->fir->producer->business_name,
            'status' => $record->status,
        ]);
    }

    /**
     * @return array<class-string<RelationManager>>
     */
    #[\Override]
    public static function getRelations(): array
    {
        return [
            WasteLotsRelationManager::class,
        ];
    }

    #[\Override]
    public static function getPages(): array
    {
        return [
            'index' => ListDeliveries::route('/'),
            'view' => ViewDelivery::route('/{record}'),
            'edit' => EditDelivery::route('/{record}/edit'),
        ];
    }
}
