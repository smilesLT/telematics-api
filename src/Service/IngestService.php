<?php

namespace App\Service;

use App\DTO\IngestRequest;
use App\DTO\RecordData;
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

        $this->em->flush();

        $accepted = 0;
        $rejected = 0;
        $errors = [];

        $conn = $this->em->getConnection();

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

            $recordedAt = $this->parseTimestamp((float) $timestamp);

            $conn->executeStatement(
                'INSERT INTO telemetry_record
                    (vehicle_id, recorded_at, latitude, longitude, altitude, speed, ignition, movement, gsm_signal, total_odometer, engine_total_fuel_used)
                 VALUES
                    (:vehicleId, :recordedAt, :latitude, :longitude, :altitude, :speed, :ignition, :movement, :gsmSignal, :totalOdometer, :engineTotalFuelUsed)
                 ON CONFLICT (vehicle_id, recorded_at) DO NOTHING',
                [
                    'vehicleId'           => $vehicle->getId(),
                    'recordedAt'          => $recordedAt->format('Y-m-d H:i:s.u'),
                    'latitude'            => (float) $latitude,
                    'longitude'           => (float) $longitude,
                    'altitude'            => isset($normalized['altitude']) ? (int) $normalized['altitude'] : null,
                    'speed'               => isset($normalized['speed']) ? (int) $normalized['speed'] : null,
                    'ignition'            => isset($normalized['ignition']) ? ((bool) $normalized['ignition'] ? 1 : 0) : null,
                    'movement'            => isset($normalized['movement']) ? ((bool) $normalized['movement'] ? 1 : 0) : null,
                    'gsmSignal'           => isset($normalized['gsmSignal']) ? (int) $normalized['gsmSignal'] : null,
                    'totalOdometer'       => isset($normalized['totalOdometer']) ? (int) $normalized['totalOdometer'] : null,
                    'engineTotalFuelUsed' => isset($normalized['engineTotalFuelUsed']) ? (int) $normalized['engineTotalFuelUsed'] : null,
                ]
            );

            $accepted++;
        }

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
