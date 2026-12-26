<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Pages;

use Modules\Roosko\Filament\Widgets\AuthorizedCapacityWidget;
use Modules\Roosko\Filament\Widgets\PlantStockByEwcWidget;
use Modules\Roosko\Filament\Widgets\PlantTodoWidget;
use Modules\Roosko\Filament\Widgets\TodayDeliveriesWidget;
use Modules\Xot\Filament\Pages\XotBaseDashboard;

/**
 * Dashboard dell'impianto, dall'urgente al dettaglio:
 * 1. «Da fare»: conteggi che portano alle liste filtrate (PlantTodoWidget);
 * 2. limiti autorizzati dal piu' pieno, con stato (AuthorizedCapacityWidget);
 * 3. conferimenti di oggi (TodayDeliveriesWidget);
 * 4. cosa c'e' in piazzale per codice EER (PlantStockByEwcWidget).
 */
class Dashboard extends XotBaseDashboard
{
    /**
     * @return array<class-string>
     */
    #[\Override]
    public function getWidgets(): array
    {
        return [
            PlantTodoWidget::class,
            AuthorizedCapacityWidget::class,
            TodayDeliveriesWidget::class,
            PlantStockByEwcWidget::class,
        ];
    }

    #[\Override]
    public function getColumns(): int|array
    {
        return 1;
    }
}
