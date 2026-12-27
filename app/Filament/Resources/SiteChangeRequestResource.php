<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Resources;

use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Modules\Roosko\Enums\SiteChangeRequestStatusEnum;
use Modules\Roosko\Filament\Resources\SiteChangeRequestResource\Pages\ListSiteChangeRequests;
use Modules\Roosko\Filament\Resources\SiteChangeRequestResource\Pages\ViewSiteChangeRequest;
use Modules\Roosko\Models\SiteChangeRequest;
use Modules\Xot\Actions\Number\FormatNumberAction;
use Modules\Xot\Filament\Resources\XotBaseResource;

/**
 * Proposte dei clienti sui propri cantieri (numero RENTRI, stato attivo), da approvare o respingere
 * (story 08, base#16). Solo elenco e dettaglio: le proposte nascono nell'area clienti e non si
 * modificano. Badge di navigazione = proposte in attesa.
 */
class SiteChangeRequestResource extends XotBaseResource
{
    protected static ?string $model = SiteChangeRequest::class;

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
            'index' => ListSiteChangeRequests::route('/'),
            'view' => ViewSiteChangeRequest::route('/{record}'),
        ];
    }

    /** Titolo calcolato (getRecordTitle), non da una colonna: senza questo Filament mostrerebbe solo «Proposta di modifica». */
    #[\Override]
    public static function hasRecordTitle(): bool
    {
        return true;
    }

    /** «Stabilimento demo · #12»: il cantiere dice di cosa si parla, il numero distingue le proposte. */
    #[\Override]
    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        if (! $record instanceof SiteChangeRequest) {
            return parent::getRecordTitle($record);
        }

        return trim(($record->site->name ?? '').' · #'.$record->id, ' ·');
    }

    #[\Override]
    public static function getNavigationBadge(): ?string
    {
        $pending = SiteChangeRequest::query()->where('status', SiteChangeRequestStatusEnum::PENDING->value)->count();

        return $pending > 0 ? app(FormatNumberAction::class)->execute($pending) : null;
    }

    #[\Override]
    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
