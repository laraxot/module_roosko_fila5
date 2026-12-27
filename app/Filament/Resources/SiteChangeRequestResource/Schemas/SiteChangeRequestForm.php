<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Resources\SiteChangeRequestResource\Schemas;

use Filament\Schemas\Components\Component;
use Modules\Xot\Filament\Resources\Schemas\XotBaseResourceForm;

/**
 * Nessun campo: le proposte nascono nell'area clienti e si decidono con Approva/Respingi, non si
 * modificano. La pagina di dettaglio costruisce comunque il form della resource.
 */
class SiteChangeRequestForm extends XotBaseResourceForm
{
    /**
     * @return array<string, Component>
     */
    public function getFormSchema(): array
    {
        return [];
    }
}
