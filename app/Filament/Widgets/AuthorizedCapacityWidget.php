<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Widgets;

use Filament\Support\Enums\Alignment;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Roosko\Actions\GetAuthorizedCapacityAction;
use Modules\Roosko\Actions\ListPlantStockAction;
use Modules\Roosko\Datas\CapacityUsageRowData;
use Modules\Roosko\Enums\CapacityUsageStateEnum;
use Modules\Roosko\Filament\Widgets\Concerns\ReadOnlyTableWidget;
use Modules\Roosko\Models\WasteLot;
use Modules\Xot\Actions\Number\FormatNumberAction;
use Modules\Xot\Filament\Widgets\XotBaseTableWidget;

/**
 * Uso dei limiti istantanei autorizzati, un codice EER per riga, dal piu' pieno
 * (GetAuthorizedCapacityAction). Lo stato (regolare, attenzione, quasi pieno, pieno) e' l'unico colore.
 * Tabella a dati custom (`records()`): le righe non sono modelli.
 */
class AuthorizedCapacityWidget extends XotBaseTableWidget
{
    use ReadOnlyTableWidget;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->can('viewAny', WasteLot::class) ?? false;
    }

    #[\Override]
    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => $this->rows())
            ->columns(array_values($this->getTableColumns()))
            ->paginated(false)
            ->stackedOnMobile()
            ->emptyStateIcon('heroicon-o-shield-check')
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
            'ewc_code' => TextColumn::make('ewc_code')
                ->weight('medium')
                ->description(static fn (array $record): string => \is_string($record['description'] ?? null) ? $record['description'] : '')
                ->wrap()
                ->icon(static fn (array $record): ?string => ($record['is_hazardous'] ?? false) === true ? 'heroicon-o-exclamation-triangle' : null)
                ->iconColor('warning'),
            'warehouse' => TextColumn::make('warehouse')
                ->visible(static fn (): bool => app(ListPlantStockAction::class)->activeWarehousesCount() > 1),
            'stock_of_limit' => TextColumn::make('stock_of_limit')->alignment(Alignment::End),
            // Uso e stato in un solo badge («97% · Quasi pieno»): sul telefono la riga resta corta.
            'state' => TextColumn::make('state')
                ->badge()
                ->formatStateUsing(static fn (CapacityUsageStateEnum $state, array $record): string => static::trans('values.usage_state', false, [
                    'usage' => \is_string($record['usage_pct'] ?? null) ? $record['usage_pct'] : '',
                    'state' => $state->getLabel(),
                ])),
        ];
    }

    /**
     * @return array<string, array<string, string|bool|CapacityUsageStateEnum>>
     */
    private function rows(): array
    {
        $number = app(FormatNumberAction::class);
        $rows = [];
        foreach (app(GetAuthorizedCapacityAction::class)->execute() as $row) {
            /** @var CapacityUsageRowData $row */
            $rows[$row->key()] = [
                'id' => $row->key(),
                'warehouse' => $row->stock->warehouseCode,
                'ewc_code' => $row->stock->ewcCode.($row->stock->isHazardous ? '*' : ''),
                'description' => $row->stock->description,
                'is_hazardous' => $row->stock->isHazardous,
                // Totali e limiti in kg interi: nei riepiloghi i grammi non dicono niente.
                'stock_of_limit' => static::trans('values.stock_of_limit', false, [
                    'stock' => $number->execute($row->stock->stockKg),
                    'limit' => $number->kilograms($row->authorizedMaxKg, 0),
                ]),
                'usage_pct' => $number->percentage($row->usagePct),
                'state' => $row->state,
            ];
        }

        return $rows;
    }
}
