<?php

declare(strict_types=1);

namespace Modules\Roosko\Datas;

use Spatie\LaravelData\Data;

/**
 * Giacenza di un codice EER in un magazzino, confrontata con il limite istantaneo
 * autorizzato (somma dei `max_storage_kg` dei codici autorizzati mappati sulle aree).
 * Lo stato rispetto alle soglie e' CapacityUsageStateEnum (GetAuthorizedCapacityAction).
 */
class StockSummaryRowData extends Data
{
    public function __construct(
        public readonly int $warehouseId,
        public readonly string $warehouseCode,
        public readonly int $ewcCodeId,
        public readonly string $ewcCode,
        public readonly string $description,
        public readonly bool $isHazardous,
        public readonly int $unitsCount,
        public readonly float $stockKg,
        public readonly ?float $authorizedMaxKg,
        public readonly ?float $usagePct,
    ) {}

    public static function make(
        int $warehouseId,
        string $warehouseCode,
        int $ewcCodeId,
        string $ewcCode,
        string $description,
        bool $isHazardous,
        int $unitsCount,
        float $stockKg,
        ?float $authorizedMaxKg,
    ): self {
        return new self(
            warehouseId: $warehouseId,
            warehouseCode: $warehouseCode,
            ewcCodeId: $ewcCodeId,
            ewcCode: $ewcCode,
            description: $description,
            isHazardous: $isHazardous,
            unitsCount: $unitsCount,
            stockKg: round($stockKg, 3),
            authorizedMaxKg: $authorizedMaxKg,
            usagePct: self::percentage($stockKg, $authorizedMaxKg),
        );
    }

    /** Uso percentuale del limite; null senza limite (o limite non positivo). */
    public static function percentage(float $stockKg, ?float $limitKg): ?float
    {
        if ($limitKg === null || $limitKg <= 0.0) {
            return null;
        }

        return round($stockKg / $limitKg * 100, 2);
    }

    /** Chiave stabile della riga per le tabelle Filament a dati custom. */
    public function key(): string
    {
        return $this->warehouseId.'-'.$this->ewcCodeId;
    }
}
