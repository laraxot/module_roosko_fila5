<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Customer\Resources\CustomerSiteResource\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Modules\Roosko\Actions\GetCustomerSiteDeliveredKgAction;
use Modules\Roosko\Actions\GetSiteChangeHistoryAction;
use Modules\Waste\Models\OperatorSite;
use Modules\Xot\Filament\Resources\Schemas\XotBaseResourceInfolist;
use Modules\Xot\Actions\Number\FormatNumberAction;

/**
 * Cantiere del cliente: dati, totale conferito e storico delle proposte di modifica (numero RENTRI,
 * stato attivo: story 08) con esito e motivo; il nome di chi ha deciso per l'impianto non si mostra.
 */
class CustomerSiteInfolist extends XotBaseResourceInfolist
{
    /**
     * @return array<string, Component>
     */
    public function getInfolistSchema(): array
    {
        return [
            'site' => Section::make('site')
                ->schema([
                    'name' => TextEntry::make('name'),
                    'operator' => TextEntry::make('operator.business_name'),
                    'rentri_site_number' => TextEntry::make('rentri_site_number'),
                    'is_active' => IconEntry::make('is_active')->boolean(),
                    'address' => TextEntry::make('address.full_address')->columnSpanFull(),
                ])
                ->columns(2),
            'deliveries' => Section::make('deliveries')
                ->schema([
                    'delivered_kg' => TextEntry::make('delivered_kg')
                        ->state(static fn (OperatorSite $record): float => app(GetCustomerSiteDeliveredKgAction::class)->execute([$record->id])[$record->id] ?? 0.0)
                        ->numeric(maxDecimalPlaces: FormatNumberAction::KG_MAX_DECIMALS)
                        ->suffix(' kg'),
                ]),
            'change_requests' => Section::make('change_requests')
                ->columnSpanFull()
                ->schema([
                    'history' => RepeatableEntry::make('change_history')
                        ->hiddenLabel()
                        ->state(static fn (OperatorSite $record): array => app(GetSiteChangeHistoryAction::class)->execute($record->id))
                        ->placeholder(self::label('empty'))
                        ->table([
                            TableColumn::make(self::label('columns.requested_at'))->width('10rem'),
                            TableColumn::make(self::label('columns.changes')),
                            TableColumn::make(self::label('columns.status'))->width('9rem'),
                            TableColumn::make(self::label('columns.decision_reason')),
                        ])
                        ->schema([
                            TextEntry::make('requested_at')->label(self::label('columns.requested_at'))->dateTime(),
                            TextEntry::make('changes')->label(self::label('columns.changes')),
                            TextEntry::make('status')->label(self::label('columns.status'))->badge(),
                            TextEntry::make('decision_reason')->label(self::label('columns.decision_reason'))->placeholder('—'),
                        ]),
                ]),
        ];
    }

    private static function label(string $key): string
    {
        $text = __('roosko::customer_site_infolist.change_requests.'.$key);

        return \is_string($text) ? $text : $key;
    }
}
