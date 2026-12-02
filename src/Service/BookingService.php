<?php

namespace App\Service;

use App\Entity\Booking;
use App\Entity\Ride;
use App\Entity\RideStop;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class BookingService
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function reserve(Ride $ride, User $passenger, int $fromPosition, int $toPosition, int $seats): Booking
    {
        $connection = $this->entityManager->getConnection();
        $connection->beginTransaction();

        try {
            $connection->fetchOne('SELECT id FROM rides WHERE id = ? FOR UPDATE', [$ride->getId()]);
            $this->entityManager->refresh($ride);

            if ($ride->getStatus() !== Ride::STATUS_OPEN || $ride->getDepartureAt() <= new \DateTimeImmutable()) {
                throw new ConflictHttpException('Ce trajet n’est plus disponible.');
            }
            if ($ride->getDriver()->getId() === $passenger->getId()) {
                throw new AccessDeniedHttpException('Vous ne pouvez pas réserver votre propre trajet.');
            }
            if ($seats < 1 || $seats > $ride->getVehicle()->getSeats()) {
                throw new UnprocessableEntityHttpException('Le nombre de places demandé est invalide.');
            }
            $start = $ride->stopAt($fromPosition);
            $end = $ride->stopAt($toPosition);
            if (!$start || !$end || $fromPosition >= $toPosition) {
                throw new UnprocessableEntityHttpException('Les étapes choisies ne forment pas un parcours valide.');
            }

            $reservations = $connection->fetchAllAssociative(
                '                SELECT s.position AS start_position, e.position AS end_position, b.seats
                 FROM bookings b
                 INNER JOIN ride_stops s ON s.id = b.start_stop_id
                 INNER JOIN ride_stops e ON e.id = b.end_stop_id
                 WHERE b.ride_id = :ride AND b.status = :status
                   AND s.position < :to AND e.position > :from',
                ['ride' => $ride->getId(), 'status' => Booking::STATUS_CONFIRMED, 'to' => $toPosition, 'from' => $fromPosition],
            );
            SegmentCapacity::assertAvailable(
                $ride->getVehicle()->getSeats(),
                $fromPosition,
                $toPosition,
                $seats,
                array_map(static fn (array $reservation): array => [
                    'start' => (int) $reservation['start_position'],
                    'end' => (int) $reservation['end_position'],
                    'seats' => (int) $reservation['seats'],
                ], $reservations),
            );

            $distance = 0.0;
            for ($position = $fromPosition + 1; $position <= $toPosition; ++$position) {
                $stop = $ride->stopAt($position);
                if (!$stop) {
                    throw new UnprocessableEntityHttpException('Le parcours du trajet est incomplet.');
                }
                $distance += $stop->getDistanceFromPreviousKm();
            }

            $booking = new Booking($ride, $passenger, $start, $end, $seats, $distance * $ride->getPricePerKm() * $seats);
            $this->entityManager->persist($booking);
            $this->entityManager->flush();
            $connection->commit();

            return $booking;
        } catch (\Throwable $exception) {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
            throw $exception;
        }
    }

    public function cancelBooking(Booking $booking, User $actor): void
    {
        if ($booking->getStatus() !== Booking::STATUS_CONFIRMED) {
            throw new ConflictHttpException('Cette réservation est déjà annulée.');
        }
        if ($booking->getPassenger()->getId() !== $actor->getId()) {
            throw new AccessDeniedHttpException('Vous ne pouvez annuler que vos propres réservations.');
        }
        $departure = $booking->getStartStop()->getArrivalAt();
        if ($departure <= new \DateTimeImmutable('+24 hours')) {
            throw new ConflictHttpException('Une réservation ne peut être annulée que plus de 24 heures avant le départ.');
        }

        $booking->cancel();
        $this->entityManager->flush();
    }

    public function cancelRide(Ride $ride, User $actor): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->beginTransaction();
        try {
            $connection->fetchOne('SELECT id FROM rides WHERE id = ? FOR UPDATE', [$ride->getId()]);
            $this->entityManager->refresh($ride);
            if ($ride->getDriver()->getId() !== $actor->getId()) {
                throw new AccessDeniedHttpException('Seul le conducteur peut annuler ce trajet.');
            }
            if ($ride->getStatus() !== Ride::STATUS_OPEN || $ride->getDepartureAt() <= new \DateTimeImmutable()) {
                throw new ConflictHttpException('Ce trajet ne peut plus être annulé.');
            }

            $ride->setStatus(Ride::STATUS_CANCELLED);
            foreach ($this->entityManager->getRepository(Booking::class)->findBy(['ride' => $ride, 'status' => Booking::STATUS_CONFIRMED]) as $booking) {
                $booking->cancel();
            }
            $this->entityManager->flush();
            $connection->commit();
        } catch (\Throwable $exception) {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
            throw $exception;
        }
    }

    public function completeIfDue(Ride $ride): bool
    {
        if ($ride->getStatus() !== Ride::STATUS_OPEN) {
            return $ride->getStatus() === Ride::STATUS_COMPLETED;
        }
        $stops = $ride->getStops();
        $lastStop = $stops->last();
        if (!$lastStop instanceof RideStop || $lastStop->getArrivalAt() > new \DateTimeImmutable()) {
            return false;
        }

        $ride->setStatus(Ride::STATUS_COMPLETED);
        $this->entityManager->flush();
        return true;
    }
}
