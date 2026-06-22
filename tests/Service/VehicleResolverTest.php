<?php

namespace App\Tests\Service;

use App\Entity\Vehicle;
use App\Repository\VehicleRepository;
use App\Service\VehicleResolver;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

class VehicleResolverTest extends TestCase
{
    private VehicleRepository $repository;
    private EntityManagerInterface $em;
    private VehicleResolver $resolver;

    protected function setUp(): void
    {
        $registry = $this->createStub(ManagerRegistry::class);
        $this->repository = $this->getMockBuilder(VehicleRepository::class)
            ->setConstructorArgs([$registry])
            ->onlyMethods(['findOneBy'])
            ->getMock();
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->resolver = new VehicleResolver($this->repository, $this->em);
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testResolvesRegistrationNumberFromRecords(): void
    {
        $this->repository->method('findOneBy')->willReturn(null);
        $this->em->expects($this->once())->method('persist');

        $vehicle = $this->resolver->resolveFromRecords([
            ['vehicleRegistrationNumberPart1' => 'ABC', 'vehicleRegistrationNumberPart2' => '123'],
        ]);

        $this->assertInstanceOf(Vehicle::class, $vehicle);
        $this->assertSame('ABC123', $vehicle->getRegistrationNumber());
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testReturnsNullWhenNoRegistrationNumber(): void
    {
        $vehicle = $this->resolver->resolveFromRecords([
            ['timestamp' => 1781849860.548, 'latitude' => 54.6872],
        ]);

        $this->assertNull($vehicle);
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testReturnsExistingVehicle(): void
    {
        $existing = new Vehicle();
        $existing->setRegistrationNumber('ABC123');

        $this->repository->method('findOneBy')->willReturn($existing);
        $this->em->expects($this->never())->method('persist');

        $vehicle = $this->resolver->resolveFromRecords([
            ['vehicleRegistrationNumberPart1' => 'ABC', 'vehicleRegistrationNumberPart2' => '123'],
        ]);

        $this->assertSame($existing, $vehicle);
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testResolvesFromFirstRecordWithBothParts(): void
    {
        $this->repository->method('findOneBy')->willReturn(null);
        $this->em->expects($this->once())->method('persist');

        $vehicle = $this->resolver->resolveFromRecords([
            ['vehicleRegistrationNumberPart1' => 'ABC'],
            ['vehicleRegistrationNumberPart1' => 'ABC', 'vehicleRegistrationNumberPart2' => '123'],
        ]);

        $this->assertInstanceOf(Vehicle::class, $vehicle);
        $this->assertSame('ABC123', $vehicle->getRegistrationNumber());
    }
}
