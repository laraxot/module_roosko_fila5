<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Resources\DeliveryResource\Tables;

use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Table;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Modules\Roosko\Enums\DeliveryStatusEnum;
use Modules\Roosko\Models\Delivery;
use Modules\Xot\Filament\Resources\Tables\XotBaseResourceTable;
use Modules\Xot\Actions\Number\FormatNumberAction;

class DeliveriesTable extends XotBaseResourceTable
{
    /**
     * FIR in eager loading: una query per pagina, non una per riga (audit R13).
     */
    #[\Override]
    public function table(Table $table): Table
    {
        return parent::table($table)->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('fir'));
    }

    /**
     * @return array<string, Column>
     */
    public function getTableColumns(): array
    {
        return [
            'code' => TextColumn::make('code')->searchable()->sortable(),
            'arrived_at' => TextColumn::make('arrived_at')->dateTime()->sortable(),
            'fir_number' => TextColumn::make('fir_number')->state(static fn (Delivery $record): string => $record->fir->displayNumber()),
            'status' => TextColumn::make('status')->badge()->sortable(),
            'accepted_kg' => TextColumn::make('accepted_kg')->numeric(maxDecimalPlaces: FormatNumberAction::KG_MAX_DECIMALS)->sortable(),
            'rejected_kg' => TextColumn::make('rejected_kg')->numeric(maxDecimalPlaces: FormatNumberAction::KG_MAX_DECIMALS)->toggleable(isToggledHiddenByDefault: true),
            'analysis_required' => IconColumn::make('analysis_required')->boolean()->falseIcon('heroicon-o-minus')->falseColor('gray'),
        ];
    }

    /**
     * Sul telefono: codice, stato e kg accettati; FIR, data e analisi nel dettaglio.
     *
     * @return list<string>
     */
    protected function getTableMobileColumns(): array
    {
        return ['code', 'status', 'accepted_kg'];
    }

    /**
     * @return array<string, BaseFilter>
     */
    public function getTableFilters(): array
    {
        return [
            'status' => SelectFilter::make('status')->options(DeliveryStatusEnum::class)->multiple(),
            'analysis_required' => TernaryFilter::make('analysis_required'),
        ];
    }

    /**
     * @return array<string, ViewAction>
     */
    public function getTableActions(): array
    {
        return [
            'view' => ViewAction::make(),
        ];
    }

    /**
     * @return array<string, never>
     */
    public function getTableBulkActions(): array
    {
        return [];
    }

    protected function getDefaultTableSortColumn(): ?string
    {
        return 'arrived_at';
    }
}
