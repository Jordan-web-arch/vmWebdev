<?php

namespace App\Controller\Api;

use App\Repository\UserRepository;
use App\Service\JwtService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

final class ApiLegacyLoginController extends AbstractController
{
    #[Route('/api/login', name: 'api_login_compat', methods: ['POST'])]
    public function login(
        Request $request,
        UserRepository $userRepository,
        UserPasswordHasherInterface $passwordHasher,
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

        $username = isset($payload['username']) ? trim((string) $payload['username']) : '';
        if ($username === '' && isset($payload['email'])) {
            $username = trim((string) $payload['email']);
        }

        $password = isset($payload['password']) ? (string) $payload['password'] : '';
        if ($password === '' && isset($payload['pass'])) {
            $password = (string) $payload['pass'];
        }

        if ($username === '' || $password === '') {
            return $this->json(['message' => 'Both username/email and password are required.'], Response::HTTP_BAD_REQUEST);
        }

        $user = $userRepository->findOneBy(['username' => $username]);
        if ($user === null || !$passwordHasher->isPasswordValid($user, $password)) {
            return $this->json(['message' => 'Invalid credentials.'], Response::HTTP_UNAUTHORIZED);
        }

        if (!$user->getIsActive()) {
            return $this->json(['message' => 'User account is inactive.'], Response::HTTP_FORBIDDEN);
        }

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
        ]);
    }
}
