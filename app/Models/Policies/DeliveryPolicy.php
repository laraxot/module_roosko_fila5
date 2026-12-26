<?php

declare(strict_types=1);

namespace Modules\Roosko\Models\Policies;

use Modules\Roosko\Models\Delivery;
use Modules\User\Models\Policies\UserBasePolicy;
use Modules\Xot\Contracts\UserContract;
use Modules\Xot\Models\Policies\Concerns\DeniesRestoreAndForceDelete;
use Modules\Xot\Models\Policies\Concerns\DeniesUndeclaredFilamentAbilities;
use Modules\Xot\Models\Policies\Concerns\RequiresOperationalPermissions;

/**
 * Abilita' dei conferimenti. `create` = "Registra arrivo" (ReceiveDeliveryHeaderAction).
 */
class DeliveryPolicy extends UserBasePolicy
{
    use DeniesRestoreAndForceDelete;
    use DeniesUndeclaredFilamentAbilities;
    use RequiresOperationalPermissions;

    #[\Override]
    public function viewAny(UserContract $user): bool
    {
        return $user->hasPermissionTo('delivery.viewAny');
    }

    public function view(UserContract $user, Delivery $_delivery): bool
    {
        return $user->hasPermissionTo('delivery.view');
    }

    public function create(UserContract $user): bool
    {
        return $user->hasPermissionTo('delivery.create');
    }

    public function update(UserContract $user, Delivery $_delivery): bool
    {
        return $user->hasPermissionTo('delivery.update');
    }

    /** Un conferimento con lotti o scritture di registro non si cancella: solo se ancora aperto. */
    public function delete(UserContract $user, Delivery $delivery): bool
    {
        return $delivery->status->isOpen() && $user->hasPermissionTo('delivery.delete');
    }

    /** Pesata della tara (WeighDeliveryTareHeaderAction): solo conferimenti ancora aperti. */
    public function weigh(UserContract $user, Delivery $delivery): bool
    {
        return $delivery->status->isOpen() && $user->hasPermissionTo('delivery.weigh');
    }

    /** Accettazione totale o parziale con unita' (AcceptDeliveryHeaderAction): scrive sul registro. */
    public function accept(UserContract $user, Delivery $delivery): bool
    {
        return $delivery->status->isOpen() && $user->hasPermissionTo('delivery.accept');
    }

    /** Respingimento integrale (RejectDeliveryHeaderAction). */
    public function reject(UserContract $user, Delivery $delivery): bool
    {
        return $delivery->status->isOpen() && $user->hasPermissionTo('delivery.reject');
    }
}
