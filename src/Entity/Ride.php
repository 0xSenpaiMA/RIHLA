<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'rides', indexes: [new ORM\Index(name: 'idx_ride_status_departure', columns: ['status', 'departure_at'])])]
class Ride
{
    public const STATUS_OPEN = 'open';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_COMPLETED = 'completed';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $driver;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Vehicle $vehicle;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $departureAt;

    #[ORM\Column(type: 'decimal', precision: 8, scale: 2)]
    private string $pricePerKm;

    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_OPEN;

    #[ORM\Column(type: 'json')]
    private array $routeGeometry = [];

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, RideStop> */
    #[ORM\OneToMany(mappedBy: 'ride', targetEntity: RideStop::class, cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $stops;

    public function __construct(User $driver, Vehicle $vehicle, \DateTimeImmutable $departureAt, float $pricePerKm)
    {
        $this->driver = $driver;
        $this->vehicle = $vehicle;
        $this->departureAt = $departureAt;
        $this->pricePerKm = number_format($pricePerKm, 2, '.', '');
        $this->createdAt = new \DateTimeImmutable();
        $this->stops = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getDriver(): User { return $this->driver; }
    public function getVehicle(): Vehicle { return $this->vehicle; }
    public function getDepartureAt(): \DateTimeImmutable { return $this->departureAt; }
    public function getPricePerKm(): float { return (float) $this->pricePerKm; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): self { $this->status = $status; return $this; }
    public function getRouteGeometry(): array { return $this->routeGeometry; }
    public function setRouteGeometry(array $routeGeometry): self { $this->routeGeometry = $routeGeometry; return $this; }
    /** @return Collection<int, RideStop> */
    public function getStops(): Collection { return $this->stops; }
    public function addStop(RideStop $stop): self
    {
        if (!$this->stops->contains($stop)) {
            $this->stops->add($stop);
            $stop->setRide($this);
        }
        return $this;
    }
    public function stopAt(int $position): ?RideStop
    {
        foreach ($this->stops as $stop) {
            if ($stop->getPosition() === $position) {
                return $stop;
            }
        }
        return null;
    }
}
