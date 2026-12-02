<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class SecurityController extends AbstractController
{
    #[Route('/connexion', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_dashboard');
        }

        return $this->render('security/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    #[Route('/inscription', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('register', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton de formulaire invalide.');
            }

            $name = trim((string) $request->request->get('fullName'));
            $email = mb_strtolower(trim((string) $request->request->get('email')));
            $password = (string) $request->request->get('password');
            $errors = [];
            if ($name === '' || mb_strlen($name) > 120) {
                $errors[] = 'Indiquez un nom de 1 à 120 caractères.';
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180) {
                $errors[] = 'Adresse e-mail invalide.';
            }
            if (strlen($password) < 10) {
                $errors[] = 'Le mot de passe doit contenir au moins 10 caractères.';
            }
            if ($entityManager->getRepository(User::class)->findOneBy(['email' => $email])) {
                $errors[] = 'Cette adresse e-mail est déjà utilisée.';
            }

            if (!$errors) {
                $user = new User($name, $email);
                $user->setPassword($passwordHasher->hashPassword($user, $password));
                try {
                    $entityManager->persist($user);
                    $entityManager->flush();
                    $this->addFlash('success', 'Votre compte est créé. Vous pouvez vous connecter.');
                    return $this->redirectToRoute('app_login');
                } catch (UniqueConstraintViolationException) {
                    $errors[] = 'Cette adresse e-mail est déjà utilisée.';
                }
            }

            return $this->render('security/register.html.twig', [
                'errors' => $errors,
                'values' => ['fullName' => $name, 'email' => $email],
            ]);
        }

        return $this->render('security/register.html.twig', ['errors' => [], 'values' => []]);
    }

    #[Route('/deconnexion', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('Cette route est interceptée par le pare-feu de sécurité.');
    }
}
