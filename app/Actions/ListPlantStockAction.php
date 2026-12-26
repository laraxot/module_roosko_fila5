<?php

declare(strict_types=1);

namespace Modules\Roosko\Actions;

use Illuminate\Support\Collection;
use Modules\Roosko\Datas\StockSummaryRowData;
use Modules\Warehouse\Models\Warehouse;
use Spatie\QueueableAction\QueueableAction;

/**
 * Giacenza per codice EER di tutti i magazzini attivi (GetPlantStockSummaryAction per magazzino),
 * in ordine di codice magazzino e poi di codice EER.
 */
class ListPlantStockAction
{
    use QueueableAction;

    public function __construct(
        private readonly GetPlantStockSummaryAction $summary,
    ) {}

    /**
     * @return Collection<int, StockSummaryRowData>
     */
    public function execute(): Collection
    {
        /** @var Collection<int, StockSummaryRowData> $rows */
        $rows = collect();

        /** @var \Illuminate\Database\Eloquent\Collection<int, Warehouse> $warehouses */
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('code')->get();
        foreach ($warehouses as $warehouse) {
            $rows = $rows->merge($this->summary->execute($warehouse));
        }

        return $rows->values();
    }

    /** Quanti magazzini attivi ci sono: con uno solo la colonna «Magazzino» non dice niente. */
    public function activeWarehousesCount(): int
    {
        return Warehouse::query()->where('is_active', true)->count();
    }
}
