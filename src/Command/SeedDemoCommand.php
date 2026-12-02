<?php

namespace App\Command;

use App\Entity\Booking;
use App\Entity\City;
use App\Entity\Ride;
use App\Entity\RideStop;
use App\Entity\User;
use App\Entity\Vehicle;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:seed-demo', description: 'Crée des données de démonstration si la base est vide.')]
final class SeedDemoCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $users = $this->entityManager->getRepository(User::class);
        if ($users->count([]) > 0) {
            $driver = $users->findOneBy(['email' => 'conductrice@covoiturage.test']);
            if ($driver) {
                $vehicle = $this->entityManager->getRepository(Vehicle::class)->findOneBy(['owner' => $driver]);
                $citiesByName = [];
                foreach ($this->entityManager->getRepository(City::class)->findAll() as $city) {
                    $citiesByName[$city->getName()] = $city;
                }

                if (!$vehicle) {
                    $output->writeln('<error>Véhicule de démonstration introuvable.</error>');
                    return Command::FAILURE;
                }

                foreach (['Agadir', 'Casablanca', 'Marrakech', 'Rabat'] as $name) {
                    if (!isset($citiesByName[$name])) {
                        $output->writeln(sprintf('<error>Ville de démonstration introuvable : %s.</error>', $name));
                        return Command::FAILURE;
                    }
                }

                $this->seedAdditionalRides($driver, $vehicle, $citiesByName, $output);
                return Command::SUCCESS;
            }

            $output->writeln('<comment>Données déjà présentes : aucun changement.</comment>');
            return Command::SUCCESS;
        }

        $cities = [];
        foreach ([
            ['Agadir', 'Souss-Massa', 30.4278, -9.5981],
            ['Casablanca', 'Casablanca-Settat', 33.5731, -7.5898],
            ['Essaouira', 'Marrakech-Safi', 31.5085, -9.7595],
            ['Marrakech', 'Marrakech-Safi', 31.6295, -7.9811],
            ['Rabat', 'Rabat-Salé-Kénitra', 34.0209, -6.8416],
            ['Safi', 'Marrakech-Safi', 32.2994, -9.2372],
            ['Taroudant', 'Souss-Massa', 30.4703, -8.8769],
            ['Tanger', 'Tanger-Tétouan-Al Hoceïma', 35.7595, -5.8340],
        ] as [$name, $region, $latitude, $longitude]) {
            $city = new City($name, $region, $latitude, $longitude);
            $this->entityManager->persist($city);
            $cities[$name] = $city;
        }

        $driver = new User('Leïla Benali', 'conductrice@covoiturage.test');
        $driver->setPassword($this->passwordHasher->hashPassword($driver, 'Covoiturage2026!'));
        $passenger = new User('Youssef Amrani', 'passager@covoiturage.test');
        $passenger->setPassword($this->passwordHasher->hashPassword($passenger, 'Covoiturage2026!'));
        $this->entityManager->persist($driver);
        $this->entityManager->persist($passenger);
        $this->entityManager->flush();

        $vehicle = new Vehicle($driver, 'Dacia', 'Logan', 'Gris', 'DEMO-2026', 3);
        $this->entityManager->persist($vehicle);
        $departure = (new \DateTimeImmutable('+3 days'))->setTime(8, 30);
        $ride = (new Ride($driver, $vehicle, $departure, 0.80))
            ->setRouteGeometry([
                'type' => 'LineString',
                'coordinates' => [[-9.5981, 30.4278], [-8.8769, 30.4703], [-7.9811, 31.6295]],
            ]);
        $firstArrival = $departure->modify('+1 hour 20 minutes');
        $lastArrival = $firstArrival->modify('+3 hours 30 minutes');
        $start = new RideStop($cities['Agadir'], 0, $departure);
        $middle = new RideStop($cities['Taroudant'], 1, $firstArrival, 82);
        $end = new RideStop($cities['Marrakech'], 2, $lastArrival, 230);
        $ride->addStop($start)->addStop($middle)->addStop($end);
        $this->entityManager->persist($ride);
        $this->entityManager->flush();

        $this->entityManager->persist(new Booking($ride, $passenger, $start, $middle, 1, 65.60));
        $this->entityManager->flush();

        $this->seedAdditionalRides($driver, $vehicle, $cities, $output);
        $output->writeln('<info>Données créées : 8 villes, comptes de démonstration, véhicule, trajet et réservation.</info>');
        return Command::SUCCESS;
    }

    private function seedAdditionalRides(User $driver, Vehicle $vehicle, array $cities, OutputInterface $output): void
    {
        $routes = [
            [['Agadir', 'Marrakech', 'Casablanca'], 3, 7, 30, [0, 260, 240]],
            [['Casablanca', 'Rabat'], 4, 9, 0, [0, 87]],
            [['Casablanca', 'Marrakech', 'Agadir'], 5, 8, 0, [0, 240, 260]],
        ];
        $existingRides = $this->entityManager->getRepository(Ride::class)->findBy(['driver' => $driver]);
        $existingRoutes = [];
        foreach ($existingRides as $existingRide) {
            $existingRoutes[] = array_map(
                static fn (RideStop $stop): string => $stop->getCity()->getName(),
                $existingRide->getStops()->toArray(),
            );
        }

        $added = 0;
        foreach ($routes as [$routeNames, $days, $hour, $minute, $distances]) {
            if (in_array($routeNames, $existingRoutes, true)) {
                continue;
            }

            $departure = (new \DateTimeImmutable(sprintf('+%d days', $days), new \DateTimeZone('Africa/Casablanca')))
                ->setTime($hour, $minute)
                ->setTimezone(new \DateTimeZone('UTC'));
            $ride = new Ride($driver, $vehicle, $departure, 0.80);
            $arrival = $departure;
            $coordinates = [];

            foreach ($routeNames as $index => $name) {
                $city = $cities[$name];
                if ($city->getLatitude() !== null && $city->getLongitude() !== null) {
                    $coordinates[] = [$city->getLongitude(), $city->getLatitude()];
                }
                if ($index > 0) {
                    $arrival = $arrival->modify(sprintf(
                        '+%d minutes',
                        max(20, (int) ceil($distances[$index] / 65 * 60)),
                    ));
                }
                $ride->addStop(new RideStop($city, $index, $arrival, $distances[$index]));
            }

            $ride->setRouteGeometry(['type' => 'LineString', 'coordinates' => $coordinates]);
            $this->entityManager->persist($ride);
            $existingRoutes[] = $routeNames;
            ++$added;
        }

        $this->entityManager->flush();
        $output->writeln(sprintf('<info>Données de démonstration : %d trajet(s) ajouté(s).</info>', $added));
    }
}
