<?php

declare(strict_types=1);

namespace Modules\Roosko\Datas;

use Modules\Roosko\Enums\CapacityUsageStateEnum;
use Spatie\LaravelData\Data;

/**
 * Un codice EER con limite istantaneo autorizzato, la sua giacenza e lo stato rispetto alle soglie.
 */
class CapacityUsageRowData extends Data
{
    public function __construct(
        public readonly StockSummaryRowData $stock,
        public readonly float $usagePct,
        public readonly float $authorizedMaxKg,
        public readonly CapacityUsageStateEnum $state,
    ) {}

    /** Chiave stabile della riga per le tabelle Filament a dati custom. */
    public function key(): string
    {
        return $this->stock->key();
    }
}
