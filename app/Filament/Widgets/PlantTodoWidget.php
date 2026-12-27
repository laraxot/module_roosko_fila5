<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Widgets;

use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Gate;
use Modules\Processing\Models\ProcessingOrder;
use Modules\Rentri\Filament\Resources\RentriTransmissionResource;
use Modules\Rentri\Models\RentriTransmission;
use Modules\Roosko\Actions\GetPlantTodoCountsAction;
use Modules\Roosko\Datas\PlantTodoCountsData;
use Modules\Roosko\Filament\Pages\TreatmentPage;
use Modules\Roosko\Filament\Resources\DeliveryResource;
use Modules\Roosko\Filament\Resources\SiteChangeRequestResource;
use Modules\Roosko\Models\Delivery;
use Modules\Roosko\Models\SiteChangeRequest;
use Modules\Roosko\Models\WasteLot;
use Modules\Warehouse\Filament\Resources\StockUnitResource;
use Modules\Warehouse\Models\StockUnit;
use Modules\Waste\Filament\Resources\FirResource;
use Modules\Waste\Models\Fir;
use Modules\Xot\Actions\Number\FormatNumberAction;
use Modules\Xot\Filament\Widgets\XotBaseStatsOverviewWidget;

/**
 * «Da fare»: la prima cosa della dashboard dell'impianto. Un conteggio per ogni lavoro in sospeso
 * (GetPlantTodoCountsAction) che porta alla lista gia' filtrata, anche in un altro pannello.
 *
 * Una voce compare solo se l'utente vede quei record (policy `viewAny`) e, per un altro pannello,
 * se puo' entrarci (`canAccessPanel`). Colore solo per lo stato: grigio a zero, ambra per il lavoro
 * da fare, rosso per gli errori (RENTRI) e per i codici quasi pieni, azzurro per il lavoro in corso.
 */
class PlantTodoWidget extends XotBaseStatsOverviewWidget
{
    protected static ?int $sort = 1;

    /** Due colonne sul telefono, tre dal desktop (fino a sette voci: l'ultima riga puo' restare incompleta). */
    protected int|array|null $columns = ['default' => 2, '@xl' => 3, '!@lg' => 3];

    public static function canView(): bool
    {
        return Gate::allows('viewAny', Delivery::class) || Gate::allows('viewAny', WasteLot::class);
    }

    protected function getHeading(): ?string
    {
        return static::trans('heading');
    }

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $counts = app(GetPlantTodoCountsAction::class)->execute();
        $filters = GetPlantTodoCountsAction::listFilters();
        $stats = [];

        if (Gate::allows('viewAny', Delivery::class)) {
            $stats[] = $this->stat('open_deliveries', $counts->openDeliveries, 'warning', 'heroicon-o-truck', DeliveryResource::getUrl('index', ['filters' => $filters['open_deliveries']]));
        }

        if (self::canOpen(StockUnit::class, 'warehouse::admin')) {
            $stats[] = $this->stat('quarantined_units', $counts->quarantinedUnits, 'warning', 'heroicon-o-shield-exclamation', StockUnitResource::getUrl('index', ['filters' => $filters['quarantined_units']], panel: 'warehouse::admin'));
        }

        if (self::canOpen(Fir::class, 'waste::admin')) {
            $stats[] = $this->stat('draft_firs', $counts->draftFirs, 'warning', 'heroicon-o-document-text', FirResource::getUrl('index', ['filters' => $filters['draft_firs']], panel: 'waste::admin'));
        }

        if (self::canOpen(RentriTransmission::class, 'rentri::admin')) {
            $stats[] = $this->stat('failed_rentri_transmissions', $counts->failedRentriTransmissions, 'danger', 'heroicon-o-cloud-arrow-up', RentriTransmissionResource::getUrl('index', ['filters' => $filters['failed_rentri_transmissions']], panel: 'rentri::admin'));
        }

        if (TreatmentPage::canAccess() && Gate::allows('viewAny', ProcessingOrder::class)) {
            $stats[] = $this->stat('running_processing_orders', $counts->runningProcessingOrders, 'info', 'heroicon-o-cog-6-tooth', TreatmentPage::getUrl());
        }

        if (Gate::allows('viewAny', SiteChangeRequest::class)) {
            $stats[] = $this->stat('pending_site_change_requests', $counts->pendingSiteChangeRequests, 'warning', 'heroicon-o-clipboard-document-check', SiteChangeRequestResource::getUrl('index', ['filters' => $filters['pending_site_change_requests']]));
        }

        if (Gate::allows('viewAny', WasteLot::class)) {
            $stats[] = $this->capacityStat($counts);
        }

        return $stats;
    }

    /**
     * Voce di un altro pannello: l'utente deve vedere quei record ed entrare nel pannello.
     *
     * @param  class-string  $model
     */
    private static function canOpen(string $model, string $panelId): bool
    {
        $user = auth()->user();
        $panels = Filament::getPanels();

        return $user instanceof FilamentUser
            && isset($panels[$panelId])
            && $user->canAccessPanel($panels[$panelId])
            && Gate::allows('viewAny', $model);
    }

    private function stat(string $key, int $count, string $color, string $icon, ?string $url): Stat
    {
        return Stat::make(static::trans('items.'.$key.'.label'), app(FormatNumberAction::class)->execute($count))
            ->description(static::trans('items.'.$key.'.'.($count > 0 ? 'pending' : 'none')))
            ->descriptionIcon($count > 0 ? $icon : 'heroicon-o-check')
            ->color($count > 0 ? $color : 'gray')
            ->url($url);
    }

    /** Codici oltre soglia: niente link, il dettaglio e' il widget della capacita' subito sotto. */
    private function capacityStat(PlantTodoCountsData $counts): Stat
    {
        $stat = $this->stat('capacity_codes', $counts->capacityCodesOverWarning, 'warning', 'heroicon-o-exclamation-triangle', null);
        if ($counts->capacityCodesCritical > 0) {
            $stat
                ->description(static::trans('items.capacity_codes.critical', false, ['count' => app(FormatNumberAction::class)->execute($counts->capacityCodesCritical)]))
                ->color('danger');
        }

        return $stat;
    }
}
