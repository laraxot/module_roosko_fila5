<?php

declare(strict_types=1);

namespace Modules\Roosko\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Modules\Xot\Traits\EnumTrait;

/**
 * Stato di un codice EER rispetto al suo limite istantaneo autorizzato.
 * Etichette, colori e icone in `lang/{it,en}/capacity_usage_state_enum.php`.
 *
 * Le soglie di attenzione e di quasi pieno sono configurabili (`roosko.authorization_usage_thresholds`);
 * il pieno no: al 100% WasteAuthorizationPlacementGuard rifiuta ogni nuova unita' di quel codice.
 * Il colore e' solo per gli stati che chiedono attenzione: lo stato regolare e' grigio.
 */
enum CapacityUsageStateEnum: string implements HasColor, HasIcon, HasLabel
{
    use EnumTrait;

    case REGULAR = 'regular';
    case WARNING = 'warning';
    case CRITICAL = 'critical';
    case FULL = 'full';

    /** Uso al quale il guard di stoccaggio rifiuta nuove unita' (limite autorizzato raggiunto). */
    public const float FULL_PCT = 100.0;

    public static function fromUsage(float $usagePct, float $warningPct, float $criticalPct): self
    {
        return match (true) {
            $usagePct >= self::FULL_PCT => self::FULL,
            $usagePct >= $criticalPct => self::CRITICAL,
            $usagePct >= $warningPct => self::WARNING,
            default => self::REGULAR,
        };
    }

    /** Il codice chiede un intervento (uscite, lavorazioni) prima di accettare altro materiale. */
    public function needsAttention(): bool
    {
        return $this !== self::REGULAR;
    }
}
