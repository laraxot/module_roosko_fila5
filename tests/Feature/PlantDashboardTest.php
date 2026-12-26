<?php

declare(strict_types=1);

namespace Modules\Roosko\Tests\Feature;

use Illuminate\Support\Facades\Queue;
use Modules\Processing\Enums\ProcessingOrderStatusEnum;
use Modules\Processing\Models\ProcessingOrder;
use Modules\Rentri\Enums\TransmissionStatusEnum;
use Modules\Rentri\Models\RentriTransmission;
use Modules\Roosko\Actions\GetAuthorizedCapacityAction;
use Modules\Roosko\Actions\GetPlantTodoCountsAction;
use Modules\Roosko\Actions\ReceiveDeliveryAction;
use Modules\Roosko\Actions\StoreLotAction;
use Modules\Roosko\Datas\CapacityUsageRowData;
use Modules\Roosko\Enums\CapacityUsageStateEnum;
use Modules\Roosko\Enums\DeliveryStatusEnum;
use Modules\Roosko\Tests\Support\PlantFixture;
use Modules\Roosko\Tests\TestCase;
use PHPUnit\Framework\Assert;

uses(TestCase::class);

beforeEach(function (): void {
    Queue::fake();
    $this->plant = PlantFixture::build();
});

describe('dashboard dell\'impianto', function (): void {
    test('capacita\' autorizzata: solo i codici con limite, dal piu\' pieno, con lo stato dalle soglie', function (): void {
        /** @var PlantFixture $plant */
        $plant = $this->plant;
        config()->set('roosko.authorization_usage_thresholds', ['warning' => 80.0, 'danger' => 95.0]);

        // Limite 10.000 kg per codice: filtri dell'olio al 96% (quarantena), plastica al 10%, residui a zero.
        $oil = $plant->receiveAndAccept($plant->oilFilters, [9600.0])['units'][0];
        app(StoreLotAction::class)->execute($oil, $plant->quarantineLocation);
        $plastics = $plant->receiveAndAccept($plant->plastics, [1000.0])['units'][0];
        app(StoreLotAction::class)->execute($plastics, $plant->storageLocation);

        $rows = app(GetAuthorizedCapacityAction::class)->execute();

        Assert::assertSame(['16 01 07', '19 12 04', '19 12 12'], $rows->map(static fn (CapacityUsageRowData $row): string => $row->stock->ewcCode)->all());
        Assert::assertSame([96.0, 10.0, 0.0], $rows->map(static fn (CapacityUsageRowData $row): float => $row->usagePct)->all());
        Assert::assertSame(
            [CapacityUsageStateEnum::CRITICAL, CapacityUsageStateEnum::REGULAR, CapacityUsageStateEnum::REGULAR],
            $rows->map(static fn (CapacityUsageRowData $row): CapacityUsageStateEnum => $row->state)->all(),
        );
    });

    test('soglie configurate: valori mancanti tornano ai default, il quasi pieno non scende sotto l\'attenzione', function (): void {
        config()->set('roosko.authorization_usage_thresholds', ['warning' => 'x']);
        Assert::assertSame([GetAuthorizedCapacityAction::DEFAULT_WARNING_PCT, GetAuthorizedCapacityAction::DEFAULT_CRITICAL_PCT], GetAuthorizedCapacityAction::thresholds());

        config()->set('roosko.authorization_usage_thresholds', ['warning' => 90, 'danger' => 70]);
        Assert::assertSame([90.0, 90.0], GetAuthorizedCapacityAction::thresholds());
    });

    test('da fare: ogni conteggio viene dallo stato di dominio che lo definisce', function (): void {
        /** @var PlantFixture $plant */
        $plant = $this->plant;
        config()->set('roosko.authorization_usage_thresholds', ['warning' => 80.0, 'danger' => 95.0]);

        // Un conferimento accettato (chiuso per la dashboard) con l'unita' messa in quarantena.
        $oil = $plant->receiveAndAccept($plant->oilFilters, [8500.0])['units'][0];
        app(StoreLotAction::class)->execute($oil, $plant->quarantineLocation);
        // Un'unita' accettata ma non ancora stoccata: non e' in quarantena.
        $plant->receiveAndAccept($plant->plastics, [500.0]);
        // Un conferimento appena arrivato: da pesare e accettare.
        $arrived = app(ReceiveDeliveryAction::class)->execute($plant->fir($plant->plastics), $plant->plant, $plant->warehouse, 16000.0);
        Assert::assertTrue($arrived->status->isOpen());

        $plant->fir($plant->plastics, status: 'draft');
        RentriTransmission::factory()->create(['status' => TransmissionStatusEnum::FAILED, 'error' => 'timeout']);
        RentriTransmission::factory()->create();
        ProcessingOrder::factory()->create(['machine_id' => $plant->shredder->id, 'status' => ProcessingOrderStatusEnum::IN_PROGRESS]);
        ProcessingOrder::factory()->create(['machine_id' => $plant->shredder->id]);

        $counts = app(GetPlantTodoCountsAction::class)->execute();

        Assert::assertSame(1, $counts->openDeliveries);
        Assert::assertSame(1, $counts->quarantinedUnits);
        Assert::assertSame(1, $counts->draftFirs);
        Assert::assertSame(1, $counts->failedRentriTransmissions);
        Assert::assertSame(1, $counts->runningProcessingOrders);
        // Filtri dell'olio all'85%: oltre l'attenzione, non ancora quasi pieno.
        Assert::assertSame(1, $counts->capacityCodesOverWarning);
        Assert::assertSame(0, $counts->capacityCodesCritical);
    });

    test('i conferimenti da chiudere sono gli stati aperti, e le liste filtrano con gli stessi vincoli dei conteggi', function (): void {
        Assert::assertSame(
            [DeliveryStatusEnum::ARRIVED, DeliveryStatusEnum::WEIGHED, DeliveryStatusEnum::INSPECTING],
            GetPlantTodoCountsAction::openDeliveryStatuses(),
        );
        Assert::assertSame(
            ['status' => ['values' => ['arrived', 'weighed', 'inspecting']]],
            GetPlantTodoCountsAction::listFilters()['open_deliveries'],
        );
        Assert::assertSame(['quarantine'], GetPlantTodoCountsAction::listFilters()['quarantined_units']['area_type']['values']);
    });
});
