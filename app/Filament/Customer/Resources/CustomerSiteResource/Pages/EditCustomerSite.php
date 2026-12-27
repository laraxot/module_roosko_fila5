<?php

declare(strict_types=1);

namespace Modules\Roosko\Filament\Customer\Resources\CustomerSiteResource\Pages;

use Modules\Roosko\Filament\Customer\Resources\CustomerSiteResource;
use Modules\Roosko\Filament\Customer\Resources\CustomerSiteResource\Schemas\CustomerSiteForm;
use Modules\Xot\Filament\Resources\Pages\XotBaseEditRecord;

/**
 * Il form di modifica non ha soggetto ne' `is_plant`: il cantiere resta del soggetto con cui
 * e' nato. L'eliminazione e' negata da CustomerBaseResource (abilita' `delete` assente).
 *
 * Numero RENTRI e stato attivo non si salvano mai da qui, anche se arrivassero nei dati del form
 * (richiesta Livewire manipolata): si propongono all'impianto (ProposeSiteChangeHeaderAction,
 * story 08). Lo decide il server, non l'assenza del campo.
 */
class EditCustomerSite extends XotBaseEditRecord
{
    protected static string $resource = CustomerSiteResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    #[\Override]
    protected function mutateFormDataBeforeSave(array $data): array
    {
        foreach (CustomerSiteForm::approvalOnlyFields() as $field) {
            unset($data[$field]);
        }

        return $data;
    }
}
