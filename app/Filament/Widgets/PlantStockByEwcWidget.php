<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Widgets;

use Filament\Support\Enums\Alignment;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Roosko\Actions\ListPlantStockAction;
use Modules\Roosko\Datas\StockSummaryRowData;
use Modules\Roosko\Filament\Widgets\Concerns\ReadOnlyTableWidget;
use Modules\Roosko\Models\WasteLot;
use Modules\Xot\Filament\Widgets\XotBaseTableWidget;

/**
 * Cosa c'e' in piazzale: unita' e kg per codice EER, solo i codici con giacenza (ListPlantStockAction).
 * Limiti e percentuali stanno in AuthorizedCapacityWidget; il magazzino compare solo se ce n'e' piu' di uno.
 * Tabella a dati custom (`records()`): le righe non sono modelli.
 */
class PlantStockByEwcWidget extends XotBaseTableWidget
{
    use ReadOnlyTableWidget;

    public static function canView(): bool
    {
        return auth()->user()?->can('viewAny', WasteLot::class) ?? false;
    }

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    #[\Override]
    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => $this->rows())
            ->columns(array_values($this->getTableColumns()))
            ->paginated(false)
            ->stackedOnMobile()
            ->emptyStateIcon('heroicon-o-cube')
            ->emptyStateHeading(static::trans('empty_state.heading'))
            ->emptyStateDescription(static::trans('empty_state.description'));
    }

    /**
     * @return array<string, TextColumn>
     */
    #[\Override]
    protected function getTableColumns(): array
    {
        return [
            'warehouse' => TextColumn::make('warehouse')
                ->visible(static fn (): bool => app(ListPlantStockAction::class)->activeWarehousesCount() > 1),
            // Il pericoloso e' l'avviso (triangolo ambra) accanto al codice con l'asterisco ufficiale.
            'ewc_code' => TextColumn::make('ewc_code')
                ->weight('medium')
                ->description(static fn (array $record): string => \is_string($record['description'] ?? null) ? $record['description'] : '')
                ->wrap()
                ->icon(static fn (array $record): ?string => ($record['is_hazardous'] ?? false) === true ? 'heroicon-o-exclamation-triangle' : null)
                ->iconColor('warning'),
            'units_count' => TextColumn::make('units_count')->numeric()->alignment(Alignment::End),
            // Totale per codice: chili interi (FormatNumberAction, regola dei riepiloghi).
            'stock_kg' => TextColumn::make('stock_kg')->numeric(maxDecimalPlaces: 0)->alignment(Alignment::End),
        ];
    }

    /**
     * @return array<string, array<string, string|int|float|bool>>
     */
    private function rows(): array
    {
        return app(ListPlantStockAction::class)->execute()
            ->filter(static fn (StockSummaryRowData $row): bool => $row->unitsCount > 0)
            ->mapWithKeys(static fn (StockSummaryRowData $row): array => [$row->key() => [
                'id' => $row->key(),
                'warehouse' => $row->warehouseCode,
                'ewc_code' => $row->ewcCode.($row->isHazardous ? '*' : ''),
                'description' => $row->description,
                'is_hazardous' => $row->isHazardous,
                'units_count' => $row->unitsCount,
                'stock_kg' => $row->stockKg,
            ]])
            ->all();
    }
}
