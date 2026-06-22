<?php

namespace App\Service;

use App\Entity\Vehicle;
use App\Repository\VehicleRepository;
use Doctrine\ORM\EntityManagerInterface;

class VehicleResolver
{
    public function __construct(
        private readonly VehicleRepository $vehicleRepository,
        private readonly EntityManagerInterface $em,
    ) {}

    public function resolveFromRecords(array $normalizedRecords): ?Vehicle
    {
        foreach ($normalizedRecords as $record) {
            $part1 = $record['vehicleRegistrationNumberPart1'] ?? null;
            $part2 = $record['vehicleRegistrationNumberPart2'] ?? null;

            if ($part1 !== null && $part2 !== null) {
                return $this->findOrCreate($part1 . $part2);
            }
        }

        return null;
    }

    private function findOrCreate(string $registrationNumber): Vehicle
    {
        $vehicle = $this->vehicleRepository->findOneBy([
            'registrationNumber' => $registrationNumber,
        ]);

        if ($vehicle === null) {
            $vehicle = new Vehicle();
            $vehicle->setRegistrationNumber($registrationNumber);
            $this->em->persist($vehicle);
        }

        return $vehicle;
    }
}
