<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Customer\Resources\CustomerSiteChangeRequestResource\Schemas;

use Filament\Schemas\Components\Component;
use Modules\Xot\Filament\Resources\Schemas\XotBaseResourceForm;

/**
 * Nessun campo: la proposta si fa dalla pagina del cantiere. Senza questa classe XotBaseResource
 * ripiegherebbe sul form della resource dell'impianto per lo stesso modello.
 */
class CustomerSiteChangeRequestForm extends XotBaseResourceForm
{
    /**
     * @return array<string, Component>
     */
    public function getFormSchema(): array
    {
        return [];
    }
}
