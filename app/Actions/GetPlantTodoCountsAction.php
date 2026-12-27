<?php

declare(strict_types=1);

namespace Modules\Roosko\Actions;

use Illuminate\Support\Collection;
use Modules\Processing\Enums\ProcessingOrderStatusEnum;
use Modules\Processing\Models\ProcessingOrder;
use Modules\Rentri\Enums\TransmissionStatusEnum;
use Modules\Rentri\Models\RentriTransmission;
use Modules\Roosko\Datas\CapacityUsageRowData;
use Modules\Roosko\Datas\PlantTodoCountsData;
use Modules\Roosko\Enums\CapacityUsageStateEnum;
use Modules\Roosko\Enums\DeliveryStatusEnum;
use Modules\Roosko\Enums\SiteChangeRequestStatusEnum;
use Modules\Roosko\Models\Delivery;
use Modules\Roosko\Models\SiteChangeRequest;
use Modules\Warehouse\Enums\AreaTypeEnum;
use Modules\Warehouse\Models\StockUnit;
use Modules\Waste\Enums\FirStatusEnum;
use Modules\Waste\Models\Fir;
use Spatie\QueueableAction\QueueableAction;

/**
 * «Cosa c'e' da fare adesso?»: un conteggio per ogni lavoro in sospeso dell'impianto, ognuno
 * preso dallo stato di dominio che lo definisce. Le stesse condizioni sono i filtri delle liste
 * a cui la dashboard porta (openDeliveryStatuses(), AreaTypeEnum::QUARANTINE, ecc.).
 */
class GetPlantTodoCountsAction
{
    use QueueableAction;

    public function __construct(
        private readonly GetAuthorizedCapacityAction $capacity,
    ) {}

    /**
     * @param  Collection<int, CapacityUsageRowData>|null  $capacity  capacita' gia' calcolata (per non rileggerla)
     */
    public function execute(?Collection $capacity = null): PlantTodoCountsData
    {
        $capacity ??= $this->capacity->execute();

        return new PlantTodoCountsData(
            openDeliveries: Delivery::query()->whereIn('status', self::values(self::openDeliveryStatuses()))->count(),
            quarantinedUnits: self::quarantinedUnitsCount(),
            draftFirs: Fir::query()->where('status', FirStatusEnum::DRAFT->value)->count(),
            failedRentriTransmissions: RentriTransmission::query()->where('status', TransmissionStatusEnum::FAILED->value)->count(),
            runningProcessingOrders: ProcessingOrder::query()->where('status', ProcessingOrderStatusEnum::IN_PROGRESS->value)->count(),
            pendingSiteChangeRequests: SiteChangeRequest::query()->where('status', SiteChangeRequestStatusEnum::PENDING->value)->count(),
            capacityCodesOverWarning: $capacity->filter(static fn (CapacityUsageRowData $row): bool => $row->state->needsAttention())->count(),
            capacityCodesCritical: $capacity->filter(static fn (CapacityUsageRowData $row): bool => \in_array($row->state, [CapacityUsageStateEnum::CRITICAL, CapacityUsageStateEnum::FULL], true))->count(),
        );
    }

    /**
     * Stati di un conferimento ancora da decidere (da pesare, in verifica, da accettare o respingere).
     *
     * @return list<DeliveryStatusEnum>
     */
    public static function openDeliveryStatuses(): array
    {
        return array_values(array_filter(DeliveryStatusEnum::cases(), static fn (DeliveryStatusEnum $status): bool => $status->isOpen()));
    }

    /**
     * Gli stessi vincoli dei conteggi, come filtri (`?filters[...]`) delle liste a cui porta la dashboard.
     *
     * @return array{
     *     open_deliveries: array{status: array{values: list<int|string>}},
     *     quarantined_units: array{area_type: array{values: list<string>}, in_stock: array{isActive: bool}},
     *     draft_firs: array{status: array{values: list<string>}},
     *     failed_rentri_transmissions: array{status: array{value: string}},
     *     pending_site_change_requests: array{status: array{values: list<string>}},
     * }
     */
    public static function listFilters(): array
    {
        return [
            'open_deliveries' => ['status' => ['values' => self::values(self::openDeliveryStatuses())]],
            'quarantined_units' => ['area_type' => ['values' => [AreaTypeEnum::QUARANTINE->value]], 'in_stock' => ['isActive' => true]],
            'draft_firs' => ['status' => ['values' => [FirStatusEnum::DRAFT->value]]],
            'failed_rentri_transmissions' => ['status' => ['value' => TransmissionStatusEnum::FAILED->value]],
            'pending_site_change_requests' => ['status' => ['values' => [SiteChangeRequestStatusEnum::PENDING->value]]],
        ];
    }

    private static function quarantinedUnitsCount(): int
    {
        $query = StockUnit::query();
        StockUnit::constrainToInStock($query);
        StockUnit::constrainToAreaTypes($query, AreaTypeEnum::QUARANTINE);

        return $query->count();
    }

    /**
     * @param  list<\BackedEnum>  $cases
     * @return list<int|string>
     */
    private static function values(array $cases): array
    {
        return array_map(static fn (\BackedEnum $case): int|string => $case->value, $cases);
    }
}
