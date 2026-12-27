<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Resources\SiteChangeRequestResource\Tables;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Roosko\Enums\SiteChangeRequestStatusEnum;
use Modules\Roosko\Filament\Actions\ApproveSiteChangeHeaderAction;
use Modules\Roosko\Filament\Actions\RejectSiteChangeHeaderAction;
use Modules\Roosko\Models\SiteChangeRequest;
use Modules\Xot\Filament\Resources\Tables\XotBaseResourceTable;

/**
 * Proposte dei clienti, dalla piu' recente. Cantiere, cliente e richiedente stanno su altre
 * connessioni (Waste, User): caricati in eager loading, colonne non ordinabili ne' ricercabili.
 * Il filtro di stato e' lo stesso con cui la dashboard («Da fare») apre la lista.
 */
class SiteChangeRequestsTable extends XotBaseResourceTable
{
    #[\Override]
    public function table(Table $table): Table
    {
        return parent::table($table)->modifyQueryUsing(static fn (Builder $query): Builder => $query->with(['site.operator', 'requester']));
    }

    /**
     * @return array<string, Column>
     */
    public function getTableColumns(): array
    {
        return [
            'created_at' => TextColumn::make('created_at')->dateTime()->sortable(),
            'site' => TextColumn::make('site.name')->wrap(),
            'customer' => TextColumn::make('site.operator.business_name')->wrap()->toggleable(),
            'changes' => TextColumn::make('changes')
                ->state(static fn (SiteChangeRequest $record): string => $record->summary())
                ->wrap(),
            'status' => TextColumn::make('status')->badge()->sortable(),
            'requester' => TextColumn::make('requester_name')
                ->state(static fn (SiteChangeRequest $record): string => SiteChangeRequest::userName($record->requester))
                ->toggleable(isToggledHiddenByDefault: true),
            'decided_at' => TextColumn::make('decided_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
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
    public function getTableActions(): array
    {
        return [
            'view' => ViewAction::make(),
            'approve' => ApproveSiteChangeHeaderAction::make(),
            'reject' => RejectSiteChangeHeaderAction::make(),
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
