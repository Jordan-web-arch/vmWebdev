<?php

namespace App\Controller\Api;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\JwtService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

final class ApiLegacyRegisterController extends AbstractController
{
    #[Route('/api/register', name: 'api_register_compat', methods: ['POST'])]
    public function register(
        Request $request,
        UserRepository $userRepository,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        JwtService $jwtService
    ): JsonResponse {
        try {
            $payload = $request->toArray();
        } catch (\JsonException) {
            $payload = $request->request->all();
        }

        if (!is_array($payload)) {
            $payload = [];
        }

        $email = isset($payload['email']) ? trim((string) $payload['email']) : '';
        if ($email === '' && isset($payload['username'])) {
            $email = trim((string) $payload['username']);
        }

        $password = isset($payload['password']) ? (string) $payload['password'] : '';
        if ($password === '' && isset($payload['pass'])) {
            $password = (string) $payload['pass'];
        }

        if ($email === '' || $password === '') {
            return $this->json(['message' => 'Both email/username and password are required.'], Response::HTTP_BAD_REQUEST);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->json(['message' => 'Please provide a valid email address.'], Response::HTTP_BAD_REQUEST);
        }

        if ($userRepository->findOneBy(['username' => $email]) !== null) {
            return $this->json(['message' => 'Email is already in use.'], Response::HTTP_CONFLICT);
        }

        $user = new User();
        $user->setUsername($email);
        $user->setRoles(['ROLE_USER']);
        $user->setIsActive(true);
        $user->setPassword($passwordHasher->hashPassword($user, $password));

        $entityManager->persist($user);
        $entityManager->flush();

        $token = $jwtService->createToken($user);

        return $this->json([
            'token_type' => 'Bearer',
            'access_token' => $token,
            'token' => $token,
            'expires_in' => $jwtService->getTtlSeconds(),
            'user' => [
                'id' => $user->getId(),
                'username' => $user->getUserIdentifier(),
                'roles' => $user->getRoles(),
                'is_active' => $user->getIsActive(),
            ],
        ], Response::HTTP_CREATED);
    }
}
