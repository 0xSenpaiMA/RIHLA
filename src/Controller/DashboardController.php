<?php

namespace App\Controller;

use App\Entity\Booking;
use App\Entity\Ride;
use App\Entity\Vehicle;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_dashboard')]
    public function index(EntityManagerInterface $entityManager): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $rides = $entityManager->getRepository(Ride::class)->findBy(['driver' => $user], ['departureAt' => 'DESC']);
        $bookings = $entityManager->getRepository(Booking::class)->findBy(['passenger' => $user], ['createdAt' => 'DESC']);
        $vehicles = $entityManager->getRepository(Vehicle::class)->findBy(['owner' => $user]);
        $driverBookings = $entityManager->getRepository(Booking::class)->createQueryBuilder('b')
            ->join('b.ride', 'r')
            ->where('r.driver = :driver')
            ->setParameter('driver', $user)
            ->orderBy('r.departureAt', 'DESC')
            ->getQuery()->getResult();

        return $this->render('dashboard/index.html.twig', [
            'rides' => $rides,
            'bookings' => $bookings,
            'vehicles' => $vehicles,
            'driverBookings' => $driverBookings,
        ]);
    }

    #[Route('/vehicules/nouveau', name: 'app_vehicle_create', methods: ['POST'])]
    public function createVehicle(Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        if (!$this->isCsrfTokenValid('new_vehicle', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton de formulaire invalide.');
        }
        $make = trim((string) $request->request->get('make'));
        $model = trim((string) $request->request->get('model'));
        $color = trim((string) $request->request->get('color'));
        $plate = mb_strtoupper(trim((string) $request->request->get('plateNumber')));
        $seats = filter_var($request->request->get('seats'), FILTER_VALIDATE_INT);

        if ($make === '' || mb_strlen($make) > 80 || $model === '' || mb_strlen($model) > 80
            || $color === '' || mb_strlen($color) > 20 || $plate === '' || mb_strlen($plate) > 20
            || $seats === false || $seats < 1 || $seats > 8) {
            $this->addFlash('error', 'Vérifiez les informations du véhicule (1 à 8 places).');
            return $this->redirectToRoute('app_dashboard');
        }
        $vehicle = new Vehicle($this->getUser(), $make, $model, $color, $plate, $seats);
        $entityManager->persist($vehicle);
        try {
            $entityManager->flush();
        } catch (\Doctrine\DBAL\Exception\UniqueConstraintViolationException) {
            $this->addFlash('error', 'Cette immatriculation est déjà enregistrée.');
            return $this->redirectToRoute('app_dashboard');
        }
        $this->addFlash('success', 'Véhicule ajouté.');

        return $this->redirectToRoute('app_dashboard');
    }
}
