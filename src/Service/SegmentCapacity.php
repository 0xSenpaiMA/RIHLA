<?php

namespace App\Service;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class SegmentCapacity
{
    /**
     * @param list<array{start: int, end: int, seats: int}> $reservations
     */
    public static function assertAvailable(int $capacity, int $from, int $to, int $requestedSeats, array $reservations): void
    {
        for ($segment = $from; $segment < $to; ++$segment) {
            $occupied = 0;
            foreach ($reservations as $reservation) {
                if ($reservation['start'] <= $segment && $reservation['end'] > $segment) {
                    $occupied += $reservation['seats'];
                }
            }
            if ($occupied + $requestedSeats > $capacity) {
                throw new ConflictHttpException('Il ne reste pas assez de places sur une partie de ce parcours.');
            }
        }
    }
}
