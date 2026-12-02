<?php

namespace App\Controller;

use App\Entity\Review;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ProfileController extends AbstractController
{
    #[Route('/membre/{id<\d+>}', name: 'app_profile')]
    public function show(User $user, EntityManagerInterface $entityManager): Response
    {
        $reviews = $entityManager->getRepository(Review::class)->findBy(['target' => $user], ['createdAt' => 'DESC']);
        $average = $reviews ? array_sum(array_map(static fn (Review $review) => $review->getRating(), $reviews)) / count($reviews) : null;

        return $this->render('profile/show.html.twig', [
            'profile' => $user,
            'reviews' => $reviews,
            'average' => $average,
        ]);
    }
}
