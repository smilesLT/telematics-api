<?php

namespace App\Service;

use App\DTO\IngestRequest;
use App\DTO\RecordData;
use App\Entity\TelemetryRecord;
use Doctrine\ORM\EntityManagerInterface;

class IngestService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AvlNormalizer $avlNormalizer,
        private readonly VehicleResolver $vehicleResolver,
    ) {}

    public function ingest(IngestRequest $request): array
    {
        $normalizedRecords = array_map(
            fn(RecordData $record) => $this->avlNormalizer->normalize($record->io),
            $request->records
        );

        $vehicle = $this->vehicleResolver->resolveFromRecords($normalizedRecords);

        if ($vehicle === null) {
            return [
                'accepted' => 0,
                'rejected' => count($request->records),
                'errors' => [['reason' => 'No vehicle registration number found in any record']],
            ];
        }

        $accepted = 0;
        $rejected = 0;
        $errors = [];

        foreach ($normalizedRecords as $index => $normalized) {
            $timestamp = $normalized['timestamp'] ?? null;
            $latitude = $normalized['latitude'] ?? null;
            $longitude = $normalized['longitude'] ?? null;

            if ($timestamp === null || $latitude === null || $longitude === null) {
                $rejected++;
                $errors[] = [
                    'index' => $index,
                    'reason' => 'Missing required fields: timestamp, latitude and longitude are required',
                ];
                continue;
            }

            $record = new TelemetryRecord();
            $record->setVehicle($vehicle);
            $record->setRecordedAt($this->parseTimestamp((float) $timestamp));
            $record->setLatitude((float) $latitude);
            $record->setLongitude((float) $longitude);
            $record->setAltitude(isset($normalized['altitude']) ? (int) $normalized['altitude'] : null);
            $record->setSpeed(isset($normalized['speed']) ? (int) $normalized['speed'] : null);
            $record->setIgnition(isset($normalized['ignition']) ? (bool) $normalized['ignition'] : null);
            $record->setMovement(isset($normalized['movement']) ? (bool) $normalized['movement'] : null);
            $record->setGsmSignal(isset($normalized['gsmSignal']) ? (int) $normalized['gsmSignal'] : null);
            $record->setTotalOdometer(isset($normalized['totalOdometer']) ? (int) $normalized['totalOdometer'] : null);
            $record->setEngineTotalFuelUsed(isset($normalized['engineTotalFuelUsed']) ? (int) $normalized['engineTotalFuelUsed'] : null);

            $this->em->persist($record);
            $accepted++;
        }

        $this->em->flush();

        return [
            'accepted' => $accepted,
            'rejected' => $rejected,
            'errors' => $errors,
        ];
    }

    private function parseTimestamp(float $timestamp): \DateTimeImmutable
    {
        return \DateTimeImmutable::createFromFormat('U.u', number_format($timestamp, 6, '.', ''));
    }
}
