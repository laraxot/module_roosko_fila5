<?php

declare(strict_types=1);

namespace Modules\Roosko\Actions;

use Illuminate\Support\Facades\Gate;
use Modules\Roosko\Enums\SiteChangeFieldEnum;
use Modules\Roosko\Enums\SiteChangeRequestStatusEnum;
use Modules\Roosko\Exceptions\RooskoException;
use Modules\Roosko\Exceptions\SiteChangeException;
use Modules\Roosko\Models\SiteChangeRequest;
use Modules\Waste\Models\OperatorSite;
use Modules\Xot\Actions\Cast\SafeStringCastAction;
use Modules\Xot\Contracts\UserContract;
use Spatie\QueueableAction\QueueableAction;
use Webmozart\Assert\Assert;

/**
 * L'impianto approva la proposta: in una transazione, con proposta e cantiere bloccati, applica i
 * valori proposti al cantiere e registra chi ha deciso e quando. Poi avvisa il cliente.
 *
 * Rifiuta (e non cambia nulla) se:
 * - la proposta non e' piu' in attesa (decisa o ritirata nel frattempo);
 * - il cantiere e' stato eliminato;
 * - un campo del cantiere non ha piu' il valore fotografato alla proposta (cambiato da altri dopo:
 *   la proposta e' superata, va respinta e rifatta sul dato attuale);
 * - il numero RENTRI proposto non ha piu' una forma valida (stesso controllo del form).
 *
 * Abilita' `approve` di SiteChangeRequestPolicy (permesso `site_change_request.decide`).
 */
class ApproveSiteChangeRequestAction
{
    use QueueableAction;

    public function __construct(
        private readonly NormalizeRentriSiteNumberAction $normalizeRentri,
        private readonly NotifySiteChangeDecidedAction $notify,
    ) {}

    public function execute(SiteChangeRequest $request, UserContract $decider): SiteChangeRequest
    {
        Gate::forUser($decider)->authorize('approve', $request);

        app(RunInPlantTransactionAction::class)->execute(function () use ($request, $decider): void {
            $locked = SiteChangeRequest::query()->lockForUpdate()->findOrFail($request->id);
            Assert::true(
                $locked->status->canTransitionTo(SiteChangeRequestStatusEnum::APPROVED),
                RooskoException::transitionMessage('#'.$locked->id, $locked->status, SiteChangeRequestStatusEnum::APPROVED),
            );

            $site = OperatorSite::query()->lockForUpdate()->find($locked->operator_site_id);
            if (! $site instanceof OperatorSite) {
                throw SiteChangeException::siteGone();
            }

            $site->forceFill($this->changes($locked, $site))->save();

            $locked->forceFill([
                'status' => SiteChangeRequestStatusEnum::APPROVED,
                'decided_by' => SafeStringCastAction::cast($decider->getAuthIdentifier()),
                'decided_at' => now(),
            ])->save();
            $request->setRawAttributes($locked->getAttributes(), true);
        });

        $this->notify->execute($request);

        return $request;
    }

    /**
     * Valori da scrivere sul cantiere, dopo aver verificato che quelli attuali siano ancora i fotografati.
     *
     * @return array<string, string|bool|null>
     */
    private function changes(SiteChangeRequest $request, OperatorSite $site): array
    {
        $changes = [];
        foreach ($request->fields() as $field) {
            $expected = $field->normalize($request->previous_values[$field->value] ?? null);
            $current = $field->currentValue($site);
            if ($current !== $expected) {
                throw SiteChangeException::outdated($field->getLabel(), $field->display($expected), $field->display($current));
            }

            $new = $field->normalize($request->requested_values[$field->value] ?? null);
            if ($field === SiteChangeFieldEnum::RENTRI_SITE_NUMBER) {
                $new = $this->normalizeRentri->execute(\is_string($new) ? $new : null);
            }
            $changes[$field->value] = $new;
        }

        return $changes;
    }
}
