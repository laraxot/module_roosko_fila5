<?php

declare(strict_types=1);

namespace Modules\Roosko\Datas;

use Spatie\LaravelData\Data;

/**
 * Le cose da fare in impianto, contate dagli stati di dominio (GetPlantTodoCountsAction).
 */
class PlantTodoCountsData extends Data
{
    public function __construct(
        /** Conferimenti arrivati e non ancora decisi (da pesare, in verifica o da accettare). */
        public readonly int $openDeliveries,
        /** Unita' ancora in giacenza in un'area di quarantena. */
        public readonly int $quarantinedUnits,
        /** FIR in bozza, da completare ed emettere. */
        public readonly int $draftFirs,
        /** Trasmissioni RENTRI fallite, da correggere e ritentare. */
        public readonly int $failedRentriTransmissions,
        /** Lavorazioni avviate e non ancora chiuse. */
        public readonly int $runningProcessingOrders,
        /** Proposte dei clienti sui cantieri (numero RENTRI, stato) in attesa di decisione. */
        public readonly int $pendingSiteChangeRequests,
        /** Codici EER oltre la soglia di attenzione del limite autorizzato. */
        public readonly int $capacityCodesOverWarning,
        /** Di questi, quanti oltre la soglia di quasi pieno (o pieni). */
        public readonly int $capacityCodesCritical,
    ) {}
}
