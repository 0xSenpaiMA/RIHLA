<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'bookings', indexes: [new ORM\Index(name: 'idx_booking_segment_status', columns: ['ride_id', 'start_stop_id', 'end_stop_id', 'status'])])]
class Booking
{
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CANCELLED = 'cancelled';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Ride $ride;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $passenger;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private RideStop $startStop;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private RideStop $endStop;

    #[ORM\Column]
    private int $seats;

    #[ORM\Column(type: 'decimal', precision: 9, scale: 2)]
    private string $totalPrice;

    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_CONFIRMED;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct(Ride $ride, User $passenger, RideStop $startStop, RideStop $endStop, int $seats, float $totalPrice)
    {
        $this->ride = $ride;
        $this->passenger = $passenger;
        $this->startStop = $startStop;
        $this->endStop = $endStop;
        $this->seats = $seats;
        $this->totalPrice = number_format($totalPrice, 2, '.', '');
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getRide(): Ride { return $this->ride; }
    public function getPassenger(): User { return $this->passenger; }
    public function getStartStop(): RideStop { return $this->startStop; }
    public function getEndStop(): RideStop { return $this->endStop; }
    public function getSeats(): int { return $this->seats; }
    public function getTotalPrice(): float { return (float) $this->totalPrice; }
    public function getStatus(): string { return $this->status; }
    public function cancel(): self { $this->status = self::STATUS_CANCELLED; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
