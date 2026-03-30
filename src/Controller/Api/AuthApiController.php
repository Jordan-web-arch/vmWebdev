<?php

namespace App\Controller\Api;

use App\Repository\UserRepository;
use App\Service\JwtService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/auth')]
final class AuthApiController extends AbstractController
{
    #[Route('/login', name: 'api_auth_login', methods: ['POST'])]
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

    #[Route('/register', name: 'api_auth_register', methods: ['POST'])]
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

        $user = new \App\Entity\User();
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
