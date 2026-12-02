<?php

namespace App\Controller;

use App\Entity\Ride;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(EntityManagerInterface $entityManager): Response
    {
        $rides = $entityManager->getRepository(Ride::class)->createQueryBuilder('r')
            ->where('r.status = :status')
            ->andWhere('r.departureAt > :now')
            ->setParameter('status', Ride::STATUS_OPEN)
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('r.departureAt', 'ASC')
            ->setMaxResults(6)
            ->getQuery()->getResult();

        return $this->render('home/index.html.twig', ['rides' => $rides]);
    }
}
