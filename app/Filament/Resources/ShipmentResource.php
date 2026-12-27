<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Resources;

use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Roosko\Filament\Resources\ShipmentResource\Pages\EditShipment;
use Modules\Roosko\Filament\Resources\ShipmentResource\Pages\ListShipments;
use Modules\Roosko\Filament\Resources\ShipmentResource\Pages\ViewShipment;
use Modules\Roosko\Filament\Resources\ShipmentResource\RelationManagers\ShipmentItemsRelationManager;
use Modules\Roosko\Models\Shipment;
use Modules\Xot\Filament\Resources\XotBaseResource;

class ShipmentResource extends XotBaseResource
{
    protected static ?string $model = Shipment::class;

    /**
     * Ricerca globale per codice dell'uscita o numero del documento di accompagnamento.
     */
    protected static ?string $recordTitleAttribute = 'code';

    /**
     * @return list<string>
     */
    #[\Override]
    public static function getGloballySearchableAttributes(): array
    {
        return ['code', 'document_number'];
    }

    /**
     * @return Builder<Model>
     */
    #[\Override]
    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with(['recipient']);
    }

    /**
     * @return array<string, string>
     */
    #[\Override]
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        if (! $record instanceof Shipment) {
            return [];
        }

        return static::globalSearchDetails([
            'recipient' => $record->recipient->business_name,
            'document_number' => $record->document_number,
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
            ShipmentItemsRelationManager::class,
        ];
    }

    #[\Override]
    public static function getPages(): array
    {
        return [
            'index' => ListShipments::route('/'),
            'view' => ViewShipment::route('/{record}'),
            'edit' => EditShipment::route('/{record}/edit'),
        ];
    }
}
