<?php

declare(strict_types=1);

namespace Modules\Roosko\Actions;

use Illuminate\Support\Facades\Gate;
use Modules\Roosko\Enums\SiteChangeRequestStatusEnum;
use Modules\Roosko\Exceptions\RooskoException;
use Modules\Roosko\Models\SiteChangeRequest;
use Modules\Xot\Actions\Cast\SafeStringCastAction;
use Modules\Xot\Contracts\UserContract;
use Spatie\QueueableAction\QueueableAction;
use Webmozart\Assert\Assert;

/**
 * Il cliente ritira la propria proposta finche' l'impianto non l'ha decisa. Resta nello storico come
 * «ritirata», con chi e quando. Abilita' `cancel` di SiteChangeRequestPolicy (solo chi l'ha fatta).
 */
class CancelSiteChangeRequestAction
{
    use QueueableAction;

    public function execute(SiteChangeRequest $request, UserContract $requester): SiteChangeRequest
    {
        Gate::forUser($requester)->authorize('cancel', $request);

        app(RunInPlantTransactionAction::class)->execute(static function () use ($request, $requester): void {
            $locked = SiteChangeRequest::query()->lockForUpdate()->findOrFail($request->id);
            Assert::true(
                $locked->status->canTransitionTo(SiteChangeRequestStatusEnum::CANCELLED),
                RooskoException::transitionMessage('#'.$locked->id, $locked->status, SiteChangeRequestStatusEnum::CANCELLED),
            );

            $locked->forceFill([
                'status' => SiteChangeRequestStatusEnum::CANCELLED,
                'decided_by' => SafeStringCastAction::cast($requester->getAuthIdentifier()),
                'decided_at' => now(),
            ])->save();
            $request->setRawAttributes($locked->getAttributes(), true);
        });

        return $request;
    }
}
