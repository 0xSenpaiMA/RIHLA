<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'cities', uniqueConstraints: [new ORM\UniqueConstraint(name: 'uniq_city_name_region', columns: ['name', 'region'])])]
class City
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    private string $name;

    #[ORM\Column(length: 100)]
    private string $region;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 7, nullable: true)]
    private ?string $latitude = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 7, nullable: true)]
    private ?string $longitude = null;

    public function __construct(string $name = '', string $region = '', ?float $latitude = null, ?float $longitude = null)
    {
        $this->name = $name;
        $this->region = $region;
        $this->latitude = $latitude === null ? null : (string) $latitude;
        $this->longitude = $longitude === null ? null : (string) $longitude;
    }

    public function getId(): ?int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getRegion(): string { return $this->region; }
    public function getLatitude(): ?float { return $this->latitude === null ? null : (float) $this->latitude; }
    public function getLongitude(): ?float { return $this->longitude === null ? null : (float) $this->longitude; }
}
