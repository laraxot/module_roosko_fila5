<?php

declare(strict_types=1);

namespace Modules\Roosko\Models\Policies;

use Modules\Roosko\Models\AreaWasteRule;
use Modules\User\Models\Policies\UserBasePolicy;
use Modules\Xot\Contracts\UserContract;
use Modules\Xot\Models\Policies\Concerns\DeniesRestoreAndForceDelete;
use Modules\Xot\Models\Policies\Concerns\DeniesUndeclaredFilamentAbilities;
use Modules\Xot\Models\Policies\Concerns\RequiresOperationalPermissions;

class AreaWasteRulePolicy extends UserBasePolicy
{
    use DeniesRestoreAndForceDelete;
    use DeniesUndeclaredFilamentAbilities;
    use RequiresOperationalPermissions;

    #[\Override]
    public function viewAny(UserContract $user): bool
    {
        return $user->hasPermissionTo('area_waste_rule.viewAny');
    }

    public function view(UserContract $user, AreaWasteRule $_areaWasteRule): bool
    {
        return $user->hasPermissionTo('area_waste_rule.view');
    }

    public function create(UserContract $user): bool
    {
        return $user->hasPermissionTo('area_waste_rule.create');
    }

    public function update(UserContract $user, AreaWasteRule $_areaWasteRule): bool
    {
        return $user->hasPermissionTo('area_waste_rule.update');
    }

    public function delete(UserContract $user, AreaWasteRule $_areaWasteRule): bool
    {
        return $user->hasPermissionTo('area_waste_rule.delete');
    }
}
