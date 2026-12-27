<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Customer\Resources\CustomerSiteChangeRequestResource\Tables;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Roosko\Enums\SiteChangeRequestStatusEnum;
use Modules\Roosko\Filament\Actions\CancelSiteChangeTableAction;
use Modules\Roosko\Filament\Customer\Resources\CustomerSiteResource;
use Modules\Roosko\Models\SiteChangeRequest;
use Modules\Xot\Filament\Resources\Tables\XotBaseResourceTable;

/**
 * Proposte del cliente, dalla piu' recente: cantiere (link alla sua pagina), cosa cambia, stato,
 * motivo del respingimento. Ritiro solo delle proprie proposte in attesa.
 */
class CustomerSiteChangeRequestsTable extends XotBaseResourceTable
{
    #[\Override]
    public function table(Table $table): Table
    {
        return parent::table($table)->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('site'));
    }

    /**
     * @return array<string, Column>
     */
    public function getTableColumns(): array
    {
        return [
            'created_at' => TextColumn::make('created_at')->dateTime()->sortable(),
            'site' => TextColumn::make('site.name')
                ->wrap()
                ->url(static fn (SiteChangeRequest $record): ?string => $record->site === null || $record->site->trashed()
                    ? null
                    : CustomerSiteResource::getUrl('view', ['record' => $record->operator_site_id])),
            'changes' => TextColumn::make('changes')
                ->state(static fn (SiteChangeRequest $record): string => $record->summary())
                ->wrap(),
            'status' => TextColumn::make('status')->badge()->sortable(),
            'decision_reason' => TextColumn::make('decision_reason')->placeholder('—')->wrap()->toggleable(),
        ];
    }

    /**
     * @return array<string, BaseFilter>
     */
    public function getTableFilters(): array
    {
        return [
            'status' => SelectFilter::make('status')->options(SiteChangeRequestStatusEnum::class)->multiple(),
        ];
    }

    /**
     * @return array<string, Action|ActionGroup>
     */
    public function getTableHeaderActions(): array
    {
        return [];
    }

    /**
     * @return array<string, Action|ActionGroup>
     */
    public function getTableActions(): array
    {
        return [
            'cancel' => CancelSiteChangeTableAction::make(),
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
        return 'created_at';
    }

    protected function getDefaultTableSortDirection(): ?string
    {
        return 'desc';
    }
}
