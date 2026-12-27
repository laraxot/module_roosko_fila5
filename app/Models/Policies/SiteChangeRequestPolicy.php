<?php

declare(strict_types=1);

namespace Modules\Roosko\Models\Policies;

use Modules\Roosko\Actions\IsCustomerSiteOfUserAction;
use Modules\Roosko\Database\Seeders\CustomerRoleSeeder;
use Modules\Roosko\Models\SiteChangeRequest;
use Modules\User\Models\Policies\UserBasePolicy;
use Modules\Waste\Models\OperatorSite;
use Modules\Xot\Actions\Cast\SafeStringCastAction;
use Modules\Xot\Contracts\UserContract;
use Modules\Xot\Models\Policies\Concerns\DeniesRestoreAndForceDelete;
use Modules\Xot\Models\Policies\Concerns\DeniesUndeclaredFilamentAbilities;
use Modules\Xot\Models\Policies\Concerns\RequiresOperationalPermissions;

/**
 * Proposte di modifica dei cantieri (story 08, base#16).
 *
 * - Personale dell'impianto: vede e decide con i permessi `site_change_request.*` (ruoli operativi).
 * - Cliente (ruolo `roosko::customer`): propone sui cantieri dei propri clienti, vede le proposte su
 *   quei cantieri, ritira solo le proprie finche' sono in attesa. L'elenco del cliente passa dallo
 *   scope dell'area clienti (CustomerSiteChangeRequestResource), non da `viewAny`.
 * - Nessuno modifica o cancella una proposta: la traccia resta. `update` e `delete` non sono
 *   dichiarate, quindi il Gate le nega (il super-admin resta escluso dai controlli, come sempre).
 */
class SiteChangeRequestPolicy extends UserBasePolicy
{
    use DeniesRestoreAndForceDelete;
    use DeniesUndeclaredFilamentAbilities;
    use RequiresOperationalPermissions;

    #[\Override]
    public function viewAny(UserContract $user): bool
    {
        return $user->hasPermissionTo('site_change_request.viewAny');
    }

    public function view(UserContract $user, SiteChangeRequest $request): bool
    {
        return $user->hasPermissionTo('site_change_request.view') || $this->ownsSite($user, $request);
    }

    /** Proposta del cliente (RequestSiteChangeAction ricontrolla che il cantiere sia suo). */
    public function create(UserContract $user): bool
    {
        return $user->hasRole(CustomerRoleSeeder::ROLE);
    }

    public function approve(UserContract $user, SiteChangeRequest $request): bool
    {
        return $request->status->isOpen() && $user->hasPermissionTo('site_change_request.decide');
    }

    public function reject(UserContract $user, SiteChangeRequest $request): bool
    {
        return $request->status->isOpen() && $user->hasPermissionTo('site_change_request.decide');
    }

    /** Solo chi ha fatto la proposta, finche' e' in attesa. */
    public function cancel(UserContract $user, SiteChangeRequest $request): bool
    {
        return $request->status->isOpen()
            && $request->requested_by === SafeStringCastAction::cast($user->getAuthIdentifier());
    }

    private function ownsSite(UserContract $user, SiteChangeRequest $request): bool
    {
        $site = $request->site;

        return $site instanceof OperatorSite && app(IsCustomerSiteOfUserAction::class)->execute($user, $site);
    }
}
