<?php

namespace App\Tests\Service;

use App\Service\SegmentCapacity;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class SegmentCapacityTest extends TestCase
{
    public function testBookingsOnDifferentSegmentsDoNotBlockEachOther(): void
    {
        self::expectNotToPerformAssertions();
        SegmentCapacity::assertAvailable(3, 0, 1, 2, [
            ['start' => 1, 'end' => 3, 'seats' => 3],
        ]);
    }

    public function testOverlappingBookingsCannotExceedCapacity(): void
    {
        $this->expectException(ConflictHttpException::class);
        SegmentCapacity::assertAvailable(3, 1, 3, 2, [
            ['start' => 0, 'end' => 2, 'seats' => 2],
        ]);
    }

    public function testAReservationCanReuseCapacityAfterAnotherPassengerLeaves(): void
    {
        self::expectNotToPerformAssertions();
        SegmentCapacity::assertAvailable(3, 2, 3, 3, [
            ['start' => 0, 'end' => 2, 'seats' => 3],
        ]);
    }
}
