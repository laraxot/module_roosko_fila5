<?php

declare(strict_types=1);

namespace Modules\Roosko\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Modules\Xot\Traits\EnumTrait;

/**
 * Stato di una proposta di modifica di un cantiere. Etichette, colori e icone in
 * `lang/{it,en}/site_change_request_status_enum.php`.
 *
 * pending ─┬─► approved  (l'impianto approva: la modifica si applica al cantiere)
 *          ├─► rejected  (l'impianto respinge, con motivo)
 *          └─► cancelled (il cliente ritira la proposta)
 *
 * Gli stati finali non si riaprono: una nuova richiesta e' una nuova proposta.
 */
enum SiteChangeRequestStatusEnum: string implements HasColor, HasIcon, HasLabel
{
    use EnumTrait;

    case PENDING = 'pending';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case CANCELLED = 'cancelled';

    public function canTransitionTo(self $to): bool
    {
        return \in_array($to, $this->allowedTransitions(), true);
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PENDING => [self::APPROVED, self::REJECTED, self::CANCELLED],
            self::APPROVED, self::REJECTED, self::CANCELLED => [],
        };
    }

    /** In attesa della decisione dell'impianto. */
    public function isOpen(): bool
    {
        return $this === self::PENDING;
    }
}
