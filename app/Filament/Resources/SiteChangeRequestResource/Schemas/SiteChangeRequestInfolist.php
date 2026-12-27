<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Resources\SiteChangeRequestResource\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Modules\Roosko\Actions\GetSiteChangeHistoryAction;
use Modules\Roosko\Models\SiteChangeRequest;
use Modules\Xot\Filament\Resources\Schemas\XotBaseResourceInfolist;

/**
 * Proposta per chi decide: cantiere e cliente, per ogni campo valore fotografato → proposto e valore
 * attuale (se diverso dal fotografato la proposta e' superata e l'approvazione verra' rifiutata),
 * poi lo storico delle proposte dello stesso cantiere.
 */
class SiteChangeRequestInfolist extends XotBaseResourceInfolist
{
    /**
     * @return array<string, Component>
     */
    public function getInfolistSchema(): array
    {
        return [
            'request' => Section::make('request')
                ->schema([
                    'site' => TextEntry::make('site.name'),
                    'customer' => TextEntry::make('site.operator.business_name'),
                    'status' => TextEntry::make('status')->badge(),
                    'created_at' => TextEntry::make('created_at')->dateTime(),
                    'requester' => TextEntry::make('requester_name')
                        ->state(static fn (SiteChangeRequest $record): string => SiteChangeRequest::userName($record->requester)),
                    'request_note' => TextEntry::make('request_note')->placeholder('—')->columnSpanFull(),
                    'decided_at' => TextEntry::make('decided_at')->dateTime()->visible(static fn (SiteChangeRequest $record): bool => $record->decided_at !== null),
                    'decider' => TextEntry::make('decider_name')
                        ->state(static fn (SiteChangeRequest $record): string => SiteChangeRequest::userName($record->decider))
                        ->visible(static fn (SiteChangeRequest $record): bool => $record->decided_at !== null),
                    'decision_reason' => TextEntry::make('decision_reason')->visible(static fn (SiteChangeRequest $record): bool => $record->decision_reason !== null)->columnSpanFull(),
                ])
                ->columns(['default' => 1, 'md' => 2, 'xl' => 3])
                ->columnSpanFull(),
            'changes' => Section::make('changes')
                ->columnSpanFull()
                ->schema([
                    'fields' => RepeatableEntry::make('fields')
                        ->hiddenLabel()
                        ->state(static fn (SiteChangeRequest $record): array => self::fieldRows($record))
                        ->table([
                            TableColumn::make(self::label('columns.field')),
                            TableColumn::make(self::label('columns.previous')),
                            TableColumn::make(self::label('columns.requested')),
                            TableColumn::make(self::label('columns.current')),
                        ])
                        ->schema([
                            TextEntry::make('field')->label(self::label('columns.field')),
                            TextEntry::make('previous')->label(self::label('columns.previous')),
                            TextEntry::make('requested')->label(self::label('columns.requested'))->weight('bold'),
                            TextEntry::make('current')->label(self::label('columns.current')),
                        ]),
                ]),
            'history' => Section::make('history')
                ->collapsible()
                ->columnSpanFull()
                ->schema([
                    'items' => RepeatableEntry::make('history_items')
                        ->hiddenLabel()
                        ->state(static fn (SiteChangeRequest $record): array => app(GetSiteChangeHistoryAction::class)->execute($record->operator_site_id))
                        ->table([
                            TableColumn::make(self::label('columns.requested_at'))->width('10rem'),
                            TableColumn::make(self::label('columns.changes')),
                            TableColumn::make(self::label('columns.status'))->width('9rem'),
                            TableColumn::make(self::label('columns.decision')),
                        ])
                        ->schema([
                            TextEntry::make('requested_at')->label(self::label('columns.requested_at'))->dateTime(),
                            TextEntry::make('changes')->label(self::label('columns.changes')),
                            TextEntry::make('status')->label(self::label('columns.status'))->badge(),
                            TextEntry::make('decision_reason')->label(self::label('columns.decision'))->placeholder('—'),
                        ]),
                ]),
        ];
    }

    /**
     * @return list<array{field: string, previous: string, requested: string, current: string}>
     */
    private static function fieldRows(SiteChangeRequest $record): array
    {
        $site = $record->site;
        $rows = [];
        foreach ($record->fields() as $field) {
            $previous = $field->normalize($record->previous_values[$field->value] ?? null);
            $current = $site === null ? null : $field->currentValue($site);
            $currentText = $site === null ? '—' : $field->display($current);
            // In attesa e valore cambiato dopo la proposta: l'approvazione verra' rifiutata, lo si vede subito.
            if ($site !== null && $record->status->isOpen() && $current !== $previous) {
                $currentText .= ' — '.self::label('outdated');
            }
            $rows[] = [
                'field' => $field->getLabel(),
                'previous' => $field->display($previous),
                'requested' => $field->display($record->requested_values[$field->value] ?? null),
                'current' => $currentText,
            ];
        }

        return $rows;
    }

    private static function label(string $key): string
    {
        $text = __('roosko::site_change_request_infolist.'.$key);

        return \is_string($text) ? $text : $key;
    }
}
