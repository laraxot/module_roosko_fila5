<?php

declare(strict_types=1);

namespace Modules\Roosko\Enums;

use Filament\Support\Contracts\HasLabel;
use Modules\Waste\Models\OperatorSite;
use Modules\Xot\Traits\EnumTrait;

/**
 * Dati di un cantiere che il cliente puo' solo proporre di cambiare (decisione base#16): hanno valore
 * legale per l'impianto (il numero RENTRI finisce nei payload di FIR e registro). Il valore del case e'
 * il nome della colonna di `operator_sites`. Etichette in `lang/{it,en}/site_change_field_enum.php`.
 */
enum SiteChangeFieldEnum: string implements HasLabel
{
    use EnumTrait;

    case RENTRI_SITE_NUMBER = 'rentri_site_number';
    case IS_ACTIVE = 'is_active';

    /**
     * Valore normalizzato per il confronto e il salvataggio: stringa (o null) per il numero, booleano per lo stato.
     */
    public function normalize(string|bool|int|null $value): string|bool|null
    {
        return match ($this) {
            self::RENTRI_SITE_NUMBER => $value === null || \is_bool($value) ? null : (trim((string) $value) === '' ? null : trim((string) $value)),
            self::IS_ACTIVE => (bool) $value,
        };
    }

    /** Valore attuale del campo sul cantiere, normalizzato. */
    public function currentValue(OperatorSite $site): string|bool|null
    {
        return match ($this) {
            self::RENTRI_SITE_NUMBER => $this->normalize($site->rentri_site_number),
            self::IS_ACTIVE => $this->normalize($site->is_active),
        };
    }

    /**
     * Valore leggibile (tabelle, notifiche): «—» per il numero vuoto, Attivo/Non attivo per lo stato.
     */
    public function display(string|bool|int|null $value): string
    {
        $normalized = $this->normalize($value);

        if (\is_string($normalized)) {
            return $normalized;
        }

        $key = match ($normalized) {
            true => 'active',
            false => 'inactive',
            null => 'empty',
        };
        $text = __('roosko::site_change_field_enum.display.'.$key);

        return \is_string($text) ? $text : $key;
    }
}
