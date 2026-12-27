<?php

declare(strict_types=1);

namespace Modules\Roosko\Actions;

use Illuminate\Support\Facades\Gate;
use Modules\Roosko\Enums\SiteChangeFieldEnum;
use Modules\Roosko\Enums\SiteChangeRequestStatusEnum;
use Modules\Roosko\Exceptions\SiteChangeException;
use Modules\Roosko\Models\SiteChangeRequest;
use Modules\Waste\Models\OperatorSite;
use Modules\Xot\Actions\Cast\SafeStringCastAction;
use Modules\Xot\Contracts\UserContract;
use Spatie\QueueableAction\QueueableAction;

/**
 * Il cliente propone di cambiare numero RENTRI e/o stato attivo di un proprio cantiere (base#16).
 * Il cantiere non cambia: si registra la proposta (valori proposti + fotografia dei valori attuali)
 * e si avvisa l'impianto. Una sola proposta in attesa per cantiere, cosi' l'impianto decide su un
 * quadro chiaro; il cantiere bloccato in scrittura serializza due proposte simultanee.
 *
 * Abilita' `create` di SiteChangeRequestPolicy (ruolo cliente) + cantiere di un cliente dell'utente.
 */
class RequestSiteChangeAction
{
    use QueueableAction;

    public function __construct(
        private readonly IsCustomerSiteOfUserAction $isCustomerSite,
        private readonly NormalizeRentriSiteNumberAction $normalizeRentri,
        private readonly NotifySiteChangeRequestedAction $notify,
    ) {}

    /**
     * @param  array<string, string|bool|int|null>  $values  colonna (SiteChangeFieldEnum) => valore proposto; gli altri campi si ignorano
     */
    public function execute(OperatorSite $site, UserContract $requester, array $values, ?string $note = null): SiteChangeRequest
    {
        Gate::forUser($requester)->authorize('create', SiteChangeRequest::class);
        if (! $this->isCustomerSite->execute($requester, $site)) {
            throw SiteChangeException::notOwnSite();
        }

        [$requested, $previous] = $this->diff($site, $values);
        $note = trim((string) $note);

        $request = app(RunInPlantTransactionAction::class)->execute(static function () use ($site, $requester, $requested, $previous, $note): SiteChangeRequest {
            OperatorSite::query()->lockForUpdate()->findOrFail($site->id);

            $pending = SiteChangeRequest::query()
                ->where('operator_site_id', $site->id)
                ->where('status', SiteChangeRequestStatusEnum::PENDING->value)
                ->exists();
            if ($pending) {
                throw SiteChangeException::pendingExists($site->name);
            }

            return SiteChangeRequest::query()->create([
                'operator_site_id' => $site->id,
                'requested_values' => $requested,
                'previous_values' => $previous,
                'request_note' => $note === '' ? null : $note,
                'requested_by' => SafeStringCastAction::cast($requester->getAuthIdentifier()),
                'status' => SiteChangeRequestStatusEnum::PENDING,
            ]);
        });

        $this->notify->execute($request);

        return $request;
    }

    /**
     * Solo i campi che cambiano davvero: [valori proposti, valori attuali].
     *
     * @param  array<string, string|bool|int|null>  $values
     * @return array{0: array<string, string|bool|null>, 1: array<string, string|bool|null>}
     */
    private function diff(OperatorSite $site, array $values): array
    {
        $requested = [];
        $previous = [];
        foreach (SiteChangeFieldEnum::cases() as $field) {
            if (! \array_key_exists($field->value, $values)) {
                continue;
            }

            $new = $field->normalize($values[$field->value]);
            if ($field === SiteChangeFieldEnum::RENTRI_SITE_NUMBER) {
                $new = $this->normalizeRentri->execute(\is_string($new) ? $new : null);
            }

            $old = $field->currentValue($site);
            if ($new !== $old) {
                $requested[$field->value] = $new;
                $previous[$field->value] = $old;
            }
        }

        if ($requested === []) {
            throw SiteChangeException::nothingChanged();
        }

        return [$requested, $previous];
    }
}
