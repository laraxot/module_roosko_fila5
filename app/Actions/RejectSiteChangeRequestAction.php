<?php

declare(strict_types=1);

namespace Modules\Roosko\Actions;

use Illuminate\Support\Facades\Gate;
use Modules\Roosko\Enums\SiteChangeRequestStatusEnum;
use Modules\Roosko\Exceptions\RooskoException;
use Modules\Roosko\Exceptions\SiteChangeException;
use Modules\Roosko\Models\SiteChangeRequest;
use Modules\Xot\Actions\Cast\SafeStringCastAction;
use Modules\Xot\Contracts\UserContract;
use Spatie\QueueableAction\QueueableAction;
use Webmozart\Assert\Assert;

/**
 * L'impianto respinge la proposta, con un motivo obbligatorio che il cliente legge. Il cantiere non
 * cambia. Abilita' `reject` di SiteChangeRequestPolicy (permesso `site_change_request.decide`).
 */
class RejectSiteChangeRequestAction
{
    use QueueableAction;

    public function __construct(
        private readonly NotifySiteChangeDecidedAction $notify,
    ) {}

    public function execute(SiteChangeRequest $request, UserContract $decider, string $reason): SiteChangeRequest
    {
        Gate::forUser($decider)->authorize('reject', $request);
        $reason = trim($reason);
        if ($reason === '') {
            throw SiteChangeException::reasonRequired();
        }

        app(RunInPlantTransactionAction::class)->execute(static function () use ($request, $decider, $reason): void {
            $locked = SiteChangeRequest::query()->lockForUpdate()->findOrFail($request->id);
            Assert::true(
                $locked->status->canTransitionTo(SiteChangeRequestStatusEnum::REJECTED),
                RooskoException::transitionMessage('#'.$locked->id, $locked->status, SiteChangeRequestStatusEnum::REJECTED),
            );

            $locked->forceFill([
                'status' => SiteChangeRequestStatusEnum::REJECTED,
                'decided_by' => SafeStringCastAction::cast($decider->getAuthIdentifier()),
                'decided_at' => now(),
                'decision_reason' => $reason,
            ])->save();
            $request->setRawAttributes($locked->getAttributes(), true);
        });

        $this->notify->execute($request);

        return $request;
    }
}
