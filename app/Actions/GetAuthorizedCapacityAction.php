<?php

declare(strict_types=1);

namespace Modules\Roosko\Actions;

use Illuminate\Support\Collection;
use Modules\Roosko\Datas\CapacityUsageRowData;
use Modules\Roosko\Datas\StockSummaryRowData;
use Modules\Roosko\Enums\CapacityUsageStateEnum;
use Spatie\QueueableAction\QueueableAction;

/**
 * Uso dei limiti istantanei autorizzati: solo i codici EER con un limite, dal piu' pieno al piu'
 * vuoto (a parita' d'uso, per codice). Lo stato viene dalle soglie `roosko.authorization_usage_thresholds`
 * (`warning` e `danger`, in % del limite); il pieno e' sempre il 100% (CapacityUsageStateEnum::FULL_PCT).
 */
class GetAuthorizedCapacityAction
{
    use QueueableAction;

    public const float DEFAULT_WARNING_PCT = 80.0;

    public const float DEFAULT_CRITICAL_PCT = 95.0;

    public function __construct(
        private readonly ListPlantStockAction $stock,
    ) {}

    /**
     * @param  Collection<int, StockSummaryRowData>|null  $rows  giacenza gia' letta (per non rileggerla)
     * @return Collection<int, CapacityUsageRowData>
     */
    public function execute(?Collection $rows = null): Collection
    {
        [$warning, $critical] = self::thresholds();

        return ($rows ?? $this->stock->execute())
            ->filter(static fn (StockSummaryRowData $row): bool => $row->usagePct !== null && $row->authorizedMaxKg !== null)
            ->map(static fn (StockSummaryRowData $row): CapacityUsageRowData => new CapacityUsageRowData(
                stock: $row,
                usagePct: (float) $row->usagePct,
                authorizedMaxKg: (float) $row->authorizedMaxKg,
                state: CapacityUsageStateEnum::fromUsage((float) $row->usagePct, $warning, $critical),
            ))
            ->sort(static fn (CapacityUsageRowData $left, CapacityUsageRowData $right): int => [$right->usagePct, $left->stock->ewcCode, $left->stock->warehouseId]
                <=> [$left->usagePct, $right->stock->ewcCode, $right->stock->warehouseId])
            ->values();
    }

    /**
     * Soglie configurate [attenzione, quasi pieno], in % del limite; valori mancanti o non numerici
     * tornano ai default. La soglia di quasi pieno non scende sotto quella di attenzione.
     *
     * @return array{0: float, 1: float}
     */
    public static function thresholds(): array
    {
        $config = config('roosko.authorization_usage_thresholds', []);
        $warning = \is_array($config) && is_numeric($config['warning'] ?? null) ? (float) $config['warning'] : self::DEFAULT_WARNING_PCT;
        $critical = \is_array($config) && is_numeric($config['danger'] ?? null) ? (float) $config['danger'] : self::DEFAULT_CRITICAL_PCT;

        return [$warning, max($warning, $critical)];
    }
}
