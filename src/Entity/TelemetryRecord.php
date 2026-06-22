<?php

namespace App\Entity;

use App\Repository\TelemetryRecordRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TelemetryRecordRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_telemetry_vehicle_recorded_at', columns: ['vehicle_id', 'recorded_at'])]
#[ORM\Index(name: 'idx_telemetry_vehicle_recorded_at', columns: ['vehicle_id', 'recorded_at'])]
class TelemetryRecord
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Vehicle $vehicle;

    #[ORM\Column]
    private \DateTimeImmutable $recordedAt;

    #[ORM\Column]
    private float $latitude;

    #[ORM\Column]
    private float $longitude;

    #[ORM\Column(nullable: true)]
    private ?int $altitude = null;

    #[ORM\Column(nullable: true)]
    private ?int $speed = null;

    #[ORM\Column(nullable: true)]
    private ?bool $ignition = null;

    #[ORM\Column(nullable: true)]
    private ?bool $movement = null;

    #[ORM\Column(type: 'smallint', nullable: true)]
    private ?int $gsmSignal = null;

    #[ORM\Column(type: 'bigint', nullable: true)]
    private ?int $totalOdometer = null;

    #[ORM\Column(type: 'bigint', nullable: true)]
    private ?int $engineTotalFuelUsed = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getVehicle(): Vehicle
    {
        return $this->vehicle;
    }

    public function setVehicle(Vehicle $vehicle): static
    {
        $this->vehicle = $vehicle;

        return $this;
    }

    public function getRecordedAt(): \DateTimeImmutable
    {
        return $this->recordedAt;
    }

    public function setRecordedAt(\DateTimeImmutable $recordedAt): static
    {
        $this->recordedAt = $recordedAt;

        return $this;
    }

    public function getLatitude(): float
    {
        return $this->latitude;
    }

    public function setLatitude(float $latitude): static
    {
        $this->latitude = $latitude;

        return $this;
    }

    public function getLongitude(): float
    {
        return $this->longitude;
    }

    public function setLongitude(float $longitude): static
    {
        $this->longitude = $longitude;

        return $this;
    }

    public function getAltitude(): ?int
    {
        return $this->altitude;
    }

    public function setAltitude(?int $altitude): static
    {
        $this->altitude = $altitude;

        return $this;
    }

    public function getSpeed(): ?int
    {
        return $this->speed;
    }

    public function setSpeed(?int $speed): static
    {
        $this->speed = $speed;

        return $this;
    }

    public function getIgnition(): ?bool
    {
        return $this->ignition;
    }

    public function setIgnition(?bool $ignition): static
    {
        $this->ignition = $ignition;

        return $this;
    }

    public function getMovement(): ?bool
    {
        return $this->movement;
    }

    public function setMovement(?bool $movement): static
    {
        $this->movement = $movement;

        return $this;
    }

    public function getGsmSignal(): ?int
    {
        return $this->gsmSignal;
    }

    public function setGsmSignal(?int $gsmSignal): static
    {
        $this->gsmSignal = $gsmSignal;

        return $this;
    }

    public function getTotalOdometer(): ?int
    {
        return $this->totalOdometer;
    }

    public function setTotalOdometer(?int $totalOdometer): static
    {
        $this->totalOdometer = $totalOdometer;

        return $this;
    }

    public function getEngineTotalFuelUsed(): ?int
    {
        return $this->engineTotalFuelUsed;
    }

    public function setEngineTotalFuelUsed(?int $engineTotalFuelUsed): static
    {
        $this->engineTotalFuelUsed = $engineTotalFuelUsed;

        return $this;
    }
}
