<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'vehicles')]
class Vehicle
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'vehicles')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $owner;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank]
    private string $make;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank]
    private string $model;

    #[ORM\Column(length: 20)]
    private string $color;

    #[ORM\Column(length: 20, unique: true)]
    private string $plateNumber;

    #[ORM\Column]
    #[Assert\Range(min: 1, max: 8)]
    private int $seats;

    public function __construct(User $owner, string $make, string $model, string $color, string $plateNumber, int $seats)
    {
        $this->owner = $owner;
        $this->make = $make;
        $this->model = $model;
        $this->color = $color;
        $this->plateNumber = $plateNumber;
        $this->seats = $seats;
    }

    public function getId(): ?int { return $this->id; }
    public function getOwner(): User { return $this->owner; }
    public function setOwner(User $owner): self { $this->owner = $owner; return $this; }
    public function getMake(): string { return $this->make; }
    public function getModel(): string { return $this->model; }
    public function getColor(): string { return $this->color; }
    public function getPlateNumber(): string { return $this->plateNumber; }
    public function getSeats(): int { return $this->seats; }
    public function getLabel(): string { return trim($this->make.' '.$this->model.' - '.$this->color); }
}
