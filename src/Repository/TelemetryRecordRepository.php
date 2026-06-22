<?php

namespace App\Repository;

use App\Entity\TelemetryRecord;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TelemetryRecord>
 */
class TelemetryRecordRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TelemetryRecord::class);
    }

    public function getMetricsForVehicleInRange(int $vehicleId, \DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        return $this->createQueryBuilder('t')
            ->select(
                'MIN(t.totalOdometer) as firstOdometer',
                'MAX(t.totalOdometer) as lastOdometer',
                'MIN(t.engineTotalFuelUsed) as firstFuel',
                'MAX(t.engineTotalFuelUsed) as lastFuel',
                'COUNT(t.id) as recordCount'
            )
            ->where('t.vehicle = :vehicleId')
            ->andWhere('t.recordedAt >= :from')
            ->andWhere('t.recordedAt <= :to')
            ->setParameter('vehicleId', $vehicleId)
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->getQuery()
            ->getSingleResult();
    }
}
