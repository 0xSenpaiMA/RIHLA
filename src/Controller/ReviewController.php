<?php

namespace App\Controller;

use App\Entity\Booking;
use App\Entity\Review;
use App\Entity\Ride;
use App\Entity\User;
use App\Service\BookingService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ReviewController extends AbstractController
{
    #[Route('/trajets/{ride<\d+>}/avis/{target<\d+>}', name: 'app_review_create', methods: ['POST'])]
    public function create(
        #[MapEntity(id: 'ride')] Ride $ride,
        #[MapEntity(id: 'target')] User $target,
        Request $request,
        EntityManagerInterface $entityManager,
        BookingService $bookingService,
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');
        /** @var User $author */
        $author = $this->getUser();
        if (!$this->isCsrfTokenValid('review_'.$ride->getId().'_'.$target->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton de formulaire invalide.');
        }

        $bookingService->completeIfDue($ride);
        $participates = false;
        if ($ride->getDriver()->getId() === $author->getId()) {
            $participates = $entityManager->getRepository(Booking::class)->findOneBy([
                'ride' => $ride, 'passenger' => $target, 'status' => Booking::STATUS_CONFIRMED,
            ]) !== null;
        } elseif ($target->getId() === $ride->getDriver()->getId()) {
            $participates = $entityManager->getRepository(Booking::class)->findOneBy([
                'ride' => $ride, 'passenger' => $author, 'status' => Booking::STATUS_CONFIRMED,
            ]) !== null;
        }
        if (!$participates || $author->getId() === $target->getId() || $ride->getStatus() !== Ride::STATUS_COMPLETED) {
            $this->addFlash('error', 'Un avis est possible uniquement entre participants, après la fin du trajet.');
            return $this->redirectToRoute('app_ride_show', ['id' => $ride->getId()]);
        }
        if ($entityManager->getRepository(Review::class)->findOneBy(['ride' => $ride, 'author' => $author, 'target' => $target])) {
            $this->addFlash('error', 'Vous avez déjà laissé un avis pour ce participant.');
            return $this->redirectToRoute('app_ride_show', ['id' => $ride->getId()]);
        }

        $rating = filter_var($request->request->get('rating'), FILTER_VALIDATE_INT);
        $comment = trim((string) $request->request->get('comment'));
        if ($rating === false || $rating < 1 || $rating > 5 || $comment === '' || mb_strlen($comment) > 1000) {
            $this->addFlash('error', 'Choisissez une note de 1 à 5 et rédigez un commentaire (1 000 caractères maximum).');
            return $this->redirectToRoute('app_ride_show', ['id' => $ride->getId()]);
        }
        $entityManager->persist(new Review($ride, $author, $target, $rating, $comment));
        try {
            $entityManager->flush();
        } catch (\Doctrine\DBAL\Exception\UniqueConstraintViolationException) {
            $this->addFlash('error', 'Vous avez déjà laissé un avis pour ce participant.');
            return $this->redirectToRoute('app_ride_show', ['id' => $ride->getId()]);
        }
        $this->addFlash('success', 'Merci pour votre avis.');

        return $this->redirectToRoute('app_ride_show', ['id' => $ride->getId()]);
    }
}
