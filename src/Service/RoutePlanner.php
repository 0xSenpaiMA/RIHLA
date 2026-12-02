<?php

namespace App\Service;

use App\Entity\City;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Doctrine\DBAL\Connection;

final class RoutePlanner
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly CacheInterface $cache,
        private readonly Connection $connection,
        #[Autowire('%env(NOMINATIM_CONTACT_EMAIL)%')]
        private readonly string $nominatimContactEmail,
    ) {
    }

    /** @return array{latitude: float, longitude: float} */
    public function geocode(string $cityName): array
    {
        $key = 'nominatim_'.hash('sha256', mb_strtolower(trim($cityName)));
        return $this->cache->get($key, function (ItemInterface $item) use ($cityName): array {
            $item->expiresAfter(60 * 60 * 24 * 30);
            if (!filter_var($this->nominatimContactEmail, FILTER_VALIDATE_EMAIL)) {
                throw new \RuntimeException('Configurez NOMINATIM_CONTACT_EMAIL avec une adresse de contact valide avant de géocoder une nouvelle ville.');
            }
            if ((int) $this->connection->fetchOne('SELECT GET_LOCK(?, 15)', ['rihla_nominatim_geocode']) !== 1) {
                throw new \RuntimeException('Le service de géocodage est occupé. Réessayez dans quelques instants.');
            }
            try {
                usleep(1_000_000);
                try {
                    $places = $this->httpClient->request('GET', 'https://nominatim.openstreetmap.org/search', [
                        'query' => ['q' => $cityName.', Morocco', 'format' => 'jsonv2', 'limit' => 1, 'email' => $this->nominatimContactEmail],
                        'headers' => ['User-Agent' => 'RihlaCovoiturage/1.0 ('.$this->nominatimContactEmail.')'],
                        'timeout' => 10,
                    ])->toArray();
                } catch (\Symfony\Contracts\HttpClient\Exception\ExceptionInterface $exception) {
                    throw new \RuntimeException('Nominatim est indisponible : '.$exception->getMessage(), 0, $exception);
                }
                if (!isset($places[0]['lat'], $places[0]['lon'])) {
                    throw new \RuntimeException(sprintf('La ville « %s » n’a pas été trouvée par Nominatim.', $cityName));
                }

                return ['latitude' => (float) $places[0]['lat'], 'longitude' => (float) $places[0]['lon']];
            } finally {
                $this->connection->executeQuery('SELECT RELEASE_LOCK(?)', ['rihla_nominatim_geocode']);
            }
        });
    }

    /** @return array{distanceKm: float, geometry: array} */
    public function route(City $from, City $to): array
    {
        $fromCoordinates = $this->coordinates($from);
        $toCoordinates = $this->coordinates($to);
        $path = sprintf(
            'https://router.project-osrm.org/route/v1/driving/%F,%F;%F,%F',
            $fromCoordinates['longitude'],
            $fromCoordinates['latitude'],
            $toCoordinates['longitude'],
            $toCoordinates['latitude'],
        );
        $key = 'osrm_'.hash('sha256', $path);
        return $this->cache->get($key, function (ItemInterface $item) use ($path): array {
            $item->expiresAfter(60 * 60 * 24);
            try {
                $response = $this->httpClient->request('GET', $path, [
                    'query' => ['overview' => 'full', 'geometries' => 'geojson'],
                    'headers' => ['User-Agent' => 'RihlaCovoiturage/1.0'],
                    'timeout' => 15,
                ])->toArray();
            } catch (\Symfony\Contracts\HttpClient\Exception\ExceptionInterface $exception) {
                throw new \RuntimeException('OSRM est indisponible : '.$exception->getMessage(), 0, $exception);
            }
            if (($response['code'] ?? null) !== 'Ok' || !isset($response['routes'][0]['distance'], $response['routes'][0]['geometry'])) {
                throw new \RuntimeException('OSRM n’a pas pu calculer l’itinéraire entre ces villes.');
            }

            return [
                'distanceKm' => round(((float) $response['routes'][0]['distance']) / 1000, 2),
                'geometry' => $response['routes'][0]['geometry'],
            ];
        });
    }

    private function coordinates(City $city): array
    {
        if ($city->getLatitude() !== null && $city->getLongitude() !== null) {
            return ['latitude' => $city->getLatitude(), 'longitude' => $city->getLongitude()];
        }
        return $this->geocode($city->getName());
    }
}
