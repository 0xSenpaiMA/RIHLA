<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'ride_stops', uniqueConstraints: [new ORM\UniqueConstraint(name: 'uniq_ride_stop_position', columns: ['ride_id', 'position'])])]
class RideStop
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'stops')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Ride $ride;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private City $city;

    #[ORM\Column]
    private int $position;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $arrivalAt;

    #[ORM\Column(type: 'decimal', precision: 7, scale: 2)]
    private string $distanceFromPreviousKm;

    public function __construct(City $city, int $position, \DateTimeImmutable $arrivalAt, float $distanceFromPreviousKm = 0)
    {
        $this->city = $city;
        $this->position = $position;
        $this->arrivalAt = $arrivalAt;
        $this->distanceFromPreviousKm = number_format($distanceFromPreviousKm, 2, '.', '');
    }

    public function getId(): ?int { return $this->id; }
    public function getRide(): Ride { return $this->ride; }
    public function setRide(Ride $ride): self { $this->ride = $ride; return $this; }
    public function getCity(): City { return $this->city; }
    public function getPosition(): int { return $this->position; }
    public function getArrivalAt(): \DateTimeImmutable { return $this->arrivalAt; }
    public function getDistanceFromPreviousKm(): float { return (float) $this->distanceFromPreviousKm; }
}
