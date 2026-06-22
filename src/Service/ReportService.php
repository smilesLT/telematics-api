<?php

namespace App\Service;

use App\DTO\ReportRequest;
use App\Repository\TelemetryRecordRepository;
use App\Repository\VehicleRepository;

class ReportService
{
    public function __construct(
        private readonly VehicleRepository $vehicleRepository,
        private readonly TelemetryRecordRepository $telemetryRecordRepository,
    ) {}

    public function getReport(ReportRequest $request): ?array
    {
        $vehicle = $this->vehicleRepository->findOneBy([
            'registrationNumber' => $request->vehicle,
        ]);

        if ($vehicle === null) {
            return null;
        }

        $from = \DateTimeImmutable::createFromFormat(\DateTimeInterface::ATOM, $request->from);
        $to = \DateTimeImmutable::createFromFormat(\DateTimeInterface::ATOM, $request->to);

        $metrics = $this->telemetryRecordRepository->getMetricsForVehicleInRange(
            $vehicle->getId(),
            $from,
            $to
        );

        $recordCount = (int) $metrics['recordCount'];

        if ($recordCount === 0) {
            return null;
        }

        $distanceMetres = max(0, (int) $metrics['lastOdometer'] - (int) $metrics['firstOdometer']);
        $fuelMillilitres = max(0, (int) $metrics['lastFuel'] - (int) $metrics['firstFuel']);

        return [
            'vehicle' => $vehicle->getRegistrationNumber(),
            'from' => $from->format(\DateTimeInterface::ATOM),
            'to' => $to->format(\DateTimeInterface::ATOM),
            'distanceKm' => round($distanceMetres / 1000, 2),
            'fuelConsumedLitres' => round($fuelMillilitres / 1000, 2),
            'recordCount' => $recordCount,
        ];
    }
}
