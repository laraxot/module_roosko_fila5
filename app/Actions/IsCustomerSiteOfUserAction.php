<?php

declare(strict_types=1);

namespace Modules\Roosko\Actions;

use Modules\Waste\Models\Operator;
use Modules\Waste\Models\OperatorSite;
use Modules\Xot\Contracts\UserContract;
use Spatie\QueueableAction\QueueableAction;

/**
 * Il cantiere e' di un cliente di cui l'utente e' membro? Stesso legame dell'area clienti
 * (cantiere → soggetto Waste → `operators.tenant_id` → `tenant_user`), ma per tutti i clienti
 * dell'utente: serve fuori dal pannello cliente (policy, actions), dove non c'e' un tenant corrente.
 * Il sito dell'impianto non e' mai un cantiere del cliente.
 */
class IsCustomerSiteOfUserAction
{
    use QueueableAction;

    public function execute(UserContract $user, OperatorSite $site): bool
    {
        if ($site->is_plant) {
            return false;
        }

        $tenantIds = $user->tenants()->allRelatedIds()->all();
        if ($tenantIds === []) {
            return false;
        }

        return Operator::query()->whereKey($site->operator_id)->whereIn('tenant_id', $tenantIds)->exists();
    }
}
