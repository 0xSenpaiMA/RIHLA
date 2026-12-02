<?php

namespace App\Controller;

use App\Entity\Booking;
use App\Entity\City;
use App\Entity\Ride;
use App\Entity\RideStop;
use App\Entity\User;
use App\Entity\Vehicle;
use App\Service\BookingService;
use App\Service\RoutePlanner;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Routing\Attribute\Route;

final class RideController extends AbstractController
{
    #[Route('/trajets', name: 'app_rides', methods: ['GET'])]
    public function index(Request $request, EntityManagerInterface $entityManager): Response
    {
        $from = mb_strtolower(trim((string) $request->query->get('depart')));
        $to = mb_strtolower(trim((string) $request->query->get('arrivee')));
        $date = trim((string) $request->query->get('date'));
        $query = $entityManager->getRepository(Ride::class)->createQueryBuilder('r')
            ->where('r.status = :status')
            ->andWhere('r.departureAt > :now')
            ->setParameter('status', Ride::STATUS_OPEN)
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('r.departureAt', 'ASC')
            ->getQuery()->getResult();
        $rides = [];
        foreach ($query as $ride) {
            if ($date !== '' && $ride->getDepartureAt()->setTimezone(new \DateTimeZone('Africa/Casablanca'))->format('Y-m-d') !== $date) {
                continue;
            }
            $stops = $ride->getStops()->toArray();
            $matchesRoute = false;
            for ($startIndex = 0; $startIndex < count($stops) - 1 && !$matchesRoute; ++$startIndex) {
                if ($from !== '' && mb_strtolower($stops[$startIndex]->getCity()->getName()) !== $from) {
                    continue;
                }
                for ($endIndex = $startIndex + 1; $endIndex < count($stops); ++$endIndex) {
                    if ($to === '' || mb_strtolower($stops[$endIndex]->getCity()->getName()) === $to) {
                        $matchesRoute = true;
                        break;
                    }
                }
            }
            if ($matchesRoute) {
                $rides[] = $ride;
            }
        }

        return $this->render('ride/index.html.twig', [
            'rides' => $rides,
            'filters' => ['depart' => $request->query->get('depart', ''), 'arrivee' => $request->query->get('arrivee', ''), 'date' => $date],
        ]);
    }

    #[Route('/trajets/nouveau', name: 'app_ride_create', methods: ['GET', 'POST'])]
    public function create(Request $request, EntityManagerInterface $entityManager, RoutePlanner $routePlanner): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        /** @var User $driver */
        $driver = $this->getUser();
        $vehicles = $entityManager->getRepository(Vehicle::class)->findBy(['owner' => $driver]);
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('new_ride', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton de formulaire invalide.');
            }
            $vehicle = $entityManager->getRepository(Vehicle::class)->findOneBy([
                'id' => (int) $request->request->get('vehicle'),
                'owner' => $driver,
            ]);
            $cityNames = array_values(array_filter(array_map('trim', preg_split('/[,;\r\n]+/', (string) $request->request->get('stops')) ?: [])));
            $departureText = trim((string) $request->request->get('departureAt'));
            $pricePerKm = filter_var($request->request->get('pricePerKm'), FILTER_VALIDATE_FLOAT);
            $errors = [];
            if (!$vehicle) {
                $errors[] = 'Choisissez un de vos véhicules.';
            }
            if (count($cityNames) < 2 || count($cityNames) > 8) {
                $errors[] = 'Indiquez entre 2 et 8 villes, dans l’ordre du trajet.';
            }
            if (count(array_filter($cityNames, static fn (string $name) => mb_strlen($name) > 100)) > 0) {
                $errors[] = 'Chaque nom de ville doit contenir au maximum 100 caractères.';
            }
            if (count(array_unique(array_map('mb_strtolower', $cityNames))) !== count($cityNames)) {
                $errors[] = 'Une même ville ne peut apparaître deux fois dans un trajet.';
            }
            if ($pricePerKm === false || $pricePerKm <= 0 || $pricePerKm > 100) {
                $errors[] = 'Le tarif au kilomètre doit être compris entre 0 et 100 MAD.';
            }
            try {
                $departureAt = (new \DateTimeImmutable($departureText, new \DateTimeZone('Africa/Casablanca')))
                    ->setTimezone(new \DateTimeZone('UTC'));
                if ($departureAt <= new \DateTimeImmutable()) {
                    $errors[] = 'La date de départ doit être dans le futur.';
                }
            } catch (\Exception) {
                $departureAt = new \DateTimeImmutable('+1 day');
                $errors[] = 'Indiquez une date et une heure de départ valides.';
            }
            $cities = [];
            if (count($cityNames) >= 2 && count($cityNames) <= 8 && !$errors) {
                foreach ($cityNames as $cityName) {
                    $city = $entityManager->getRepository(City::class)->createQueryBuilder('c')
                        ->where('LOWER(c.name) = :name')->setParameter('name', mb_strtolower($cityName))
                        ->getQuery()->getOneOrNullResult();
                    if (!$city) {
                        try {
                            $coordinates = $routePlanner->geocode($cityName);
                            $city = new City($cityName, 'Maroc', $coordinates['latitude'], $coordinates['longitude']);
                            $entityManager->persist($city);
                        } catch (\RuntimeException $exception) {
                            $errors[] = sprintf('Ville « %s » introuvable : %s', $cityName, $exception->getMessage());
                        }
                    }
                    if ($city) {
                        $cities[] = $city;
                    }
                }
            }
            if (!$errors) {
                $routes = [];
                $totalDistance = 0.0;
                try {
                    foreach ($cities as $index => $city) {
                        if ($index === 0) {
                            $routes[] = ['distanceKm' => 0.0, 'geometry' => ['coordinates' => []]];
                            continue;
                        }
                        $routes[] = $routePlanner->route($cities[$index - 1], $city);
                        $totalDistance += $routes[$index]['distanceKm'];
                    }
                } catch (\RuntimeException $exception) {
                    $this->addFlash('error', 'Impossible de calculer cet itinéraire : '.$exception->getMessage());
                }
                if (count($routes) === count($cities)) {
                    $entityManager->flush();
                    $ride = (new Ride($driver, $vehicle, $departureAt, $pricePerKm))
                        ->setRouteGeometry($this->combineGeometry($routes));
                    $arrival = $departureAt;
                    foreach ($cities as $index => $city) {
                        if ($index > 0) {
                            $arrival = $arrival->modify(sprintf('+%d minutes', max(20, (int) ceil($routes[$index]['distanceKm'] / 65 * 60))));
                        }
                        $ride->addStop(new RideStop($city, $index, $arrival, $routes[$index]['distanceKm']));
                    }
                    $entityManager->persist($ride);
                    $entityManager->flush();
                    $suggestedFare = $totalDistance * $pricePerKm;
                    $this->addFlash('success', sprintf('Trajet publié — %.1f km. Prix estimé par place sur le trajet complet : %.2f MAD.', $totalDistance, $suggestedFare));
                    return $this->redirectToRoute('app_ride_show', ['id' => $ride->getId()]);
                }
            } else {
                foreach ($errors as $error) {
                    $this->addFlash('error', $error);
                }
            }
        }

        $cities = $entityManager->getRepository(City::class)->findBy([], ['name' => 'ASC']);
        return $this->render('ride/create.html.twig', ['vehicles' => $vehicles, 'cities' => $cities]);
    }

    #[Route('/trajets/{id<\d+>}', name: 'app_ride_show', methods: ['GET'])]
    public function show(Ride $ride, EntityManagerInterface $entityManager): Response
    {
        $bookings = $entityManager->getRepository(Booking::class)->findBy(['ride' => $ride, 'status' => Booking::STATUS_CONFIRMED]);
        $completed = false;
        if ($ride->getStatus() === Ride::STATUS_OPEN && $ride->getStops()->last()->getArrivalAt() <= new \DateTimeImmutable()) {
            $ride->setStatus(Ride::STATUS_COMPLETED);
            $entityManager->flush();
            $completed = true;
        } else {
            $completed = $ride->getStatus() === Ride::STATUS_COMPLETED;
        }
        $reviews = $entityManager->getRepository(\App\Entity\Review::class)->findBy(['ride' => $ride]);

        return $this->render('ride/show.html.twig', [
            'ride' => $ride,
            'bookings' => $bookings,
            'completed' => $completed,
            'reviews' => $reviews,
            'isBooked' => $this->getUser() && $entityManager->getRepository(Booking::class)->findOneBy([
                'ride' => $ride,
                'passenger' => $this->getUser(),
                'status' => Booking::STATUS_CONFIRMED,
            ]) !== null,
        ]);
    }

    #[Route('/trajets/{id<\d+>}/reserver', name: 'app_booking_create', methods: ['POST'])]
    public function book(Ride $ride, Request $request, BookingService $bookingService): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        if (!$this->isCsrfTokenValid('book_'.$ride->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton de formulaire invalide.');
        }
        try {
            $bookingService->reserve(
                $ride,
                $this->getUser(),
                (int) $request->request->get('from'),
                (int) $request->request->get('to'),
                (int) $request->request->get('seats'),
            );
            $this->addFlash('success', 'Votre réservation est confirmée. Paiement simulé, aucun débit réel.');
        } catch (HttpExceptionInterface $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_ride_show', ['id' => $ride->getId()]);
    }

    #[Route('/trajets/{id<\d+>}/annuler', name: 'app_ride_cancel', methods: ['POST'])]
    public function cancel(Ride $ride, Request $request, BookingService $bookingService): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        if (!$this->isCsrfTokenValid('cancel_ride_'.$ride->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton de formulaire invalide.');
        }
        try {
            $bookingService->cancelRide($ride, $this->getUser());
            $this->addFlash('success', 'Trajet annulé et passagers prévenus dans leur espace.');
        } catch (HttpExceptionInterface $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_ride_show', ['id' => $ride->getId()]);
    }

    #[Route('/reservations/{id<\d+>}/annuler', name: 'app_booking_cancel', methods: ['POST'])]
    public function cancelBooking(Booking $booking, Request $request, BookingService $bookingService): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        if (!$this->isCsrfTokenValid('cancel_booking_'.$booking->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton de formulaire invalide.');
        }
        try {
            $bookingService->cancelBooking($booking, $this->getUser());
            $this->addFlash('success', 'Réservation annulée. Les places sont de nouveau disponibles.');
        } catch (HttpExceptionInterface $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_dashboard');
    }

    private function combineGeometry(array $routes): array
    {
        $coordinates = [];
        foreach ($routes as $route) {
            foreach ($route['geometry']['coordinates'] ?? [] as $point) {
                if (!$coordinates || end($coordinates) !== $point) {
                    $coordinates[] = $point;
                }
            }
        }
        return ['type' => 'LineString', 'coordinates' => $coordinates];
    }
}
