<?php

declare(strict_types=1);

namespace Modules\Roosko\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Roosko\Enums\SiteChangeFieldEnum;
use Modules\Roosko\Enums\SiteChangeRequestStatusEnum;
use Modules\User\Models\User;
use Modules\Waste\Models\OperatorSite;

/**
 * Proposta del cliente di cambiare il numero di iscrizione RENTRI o lo stato attivo di un proprio
 * cantiere (decisione base#16, story 08). Il cantiere cambia solo quando l'impianto approva
 * (ApproveSiteChangeRequestAction); proposta e decisione restano qui come traccia.
 *
 * `requested_values` e `previous_values` hanno le stesse chiavi (colonne di `operator_sites`,
 * SiteChangeFieldEnum): il valore proposto e la fotografia del valore al momento della proposta.
 * All'approvazione il valore attuale del cantiere deve essere ancora quello fotografato, altrimenti
 * la proposta e' superata e si rifiuta.
 *
 * @property int $id
 * @property int $operator_site_id
 * @property array<string, string|bool|null> $requested_values
 * @property array<string, string|bool|null> $previous_values
 * @property string|null $request_note
 * @property string $requested_by
 * @property SiteChangeRequestStatusEnum $status
 * @property string|null $decided_by
 * @property Carbon|null $decided_at
 * @property string|null $decision_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $created_by
 * @property string|null $updated_by
 *
 * @property-read OperatorSite|null $site
 * @property-read User|null $requester
 * @property-read User|null $decider
 */
class SiteChangeRequest extends BaseModel
{
    /** @var list<string> */
    protected $fillable = [
        'operator_site_id',
        'requested_values',
        'previous_values',
        'request_note',
        'requested_by',
        'status',
        'decided_by',
        'decided_at',
        'decision_reason',
    ];

    /**
     * Cantiere della proposta (anche se nel frattempo eliminato: la traccia resta leggibile).
     *
     * @return BelongsTo<OperatorSite, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(OperatorSite::class, 'operator_site_id')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * Nome di chi ha proposto o deciso, per lo storico. Il campo `name` se c'e': getFilamentName()
     * lo concatena a nome e cognome e su utenti con tutti e tre i campi lo ripeteva («Giulia Rossi
     * Giulia Rossi»).
     */
    public static function userName(?User $user): string
    {
        if (! $user instanceof User) {
            return '';
        }

        $name = trim((string) $user->name);

        return $name !== '' ? $name : $user->getFilamentName();
    }

    /**
     * Campi proposti, nell'ordine dell'enum.
     *
     * @return list<SiteChangeFieldEnum>
     */
    public function fields(): array
    {
        return array_values(array_filter(
            SiteChangeFieldEnum::cases(),
            fn (SiteChangeFieldEnum $field): bool => \array_key_exists($field->value, $this->requested_values),
        ));
    }

    /**
     * «N. iscrizione RENTRI: OP1 → OP2; Attivo: Attivo → Non attivo», per tabelle e notifiche.
     */
    public function summary(): string
    {
        return implode('; ', array_map(
            fn (SiteChangeFieldEnum $field): string => $field->getLabel().': '
                .$field->display($this->previous_values[$field->value] ?? null).' → '
                .$field->display($this->requested_values[$field->value] ?? null),
            $this->fields(),
        ));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'operator_site_id' => 'integer',
            'requested_values' => 'array',
            'previous_values' => 'array',
            'status' => SiteChangeRequestStatusEnum::class,
            'decided_at' => 'datetime',
        ]);
    }
}
