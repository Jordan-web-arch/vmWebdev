<?php

namespace App\Controller\Api;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\JwtService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

abstract class BaseApiController extends AbstractController
{
    private ?User $apiUser = null;

    public function __construct(
        private readonly JwtService $jwtService,
        private readonly UserRepository $userRepository
    ) {
    }

    protected function ensureAuthenticated(Request $request): ?JsonResponse
    {
        $token = $this->extractToken($request);
        if ($token === '') {
            return $this->json(['message' => 'Missing authentication token.'], Response::HTTP_UNAUTHORIZED);
        }

        $payload = $this->jwtService->decode($token);
        if ($payload === null) {
            return $this->json(['message' => 'Invalid or expired token.'], Response::HTTP_UNAUTHORIZED);
        }

        $userId = isset($payload['sub']) ? (int) $payload['sub'] : 0;
        if ($userId <= 0) {
            return $this->json(['message' => 'Invalid token subject.'], Response::HTTP_UNAUTHORIZED);
        }

        $user = $this->userRepository->find($userId);
        if (!$user instanceof User || !$user->getIsActive()) {
            return $this->json(['message' => 'User is not authorized.'], Response::HTTP_UNAUTHORIZED);
        }

        $this->apiUser = $user;
        return null;
    }

    private function extractToken(Request $request): string
    {
        $authorizationHeader = (string) $request->headers->get('Authorization', '');
        if (str_starts_with($authorizationHeader, 'Bearer ')) {
            return trim(substr($authorizationHeader, 7));
        }

        $xAuthToken = (string) $request->headers->get('X-Auth-Token', '');
        if ($xAuthToken !== '') {
            return trim($xAuthToken);
        }

        $tokenHeader = (string) $request->headers->get('token', '');
        if ($tokenHeader !== '') {
            return trim($tokenHeader);
        }

        return '';
    }

    protected function ensureAnyRole(array $roles): ?JsonResponse
    {
        $apiUser = $this->getApiUser();
        if (array_intersect($roles, $apiUser->getRoles()) !== []) {
            return null;
        }

        return $this->json(['message' => 'Forbidden.'], Response::HTTP_FORBIDDEN);
    }

    protected function getApiUser(): User
    {
        if (!$this->apiUser instanceof User) {
            throw new \LogicException('API user has not been authenticated.');
        }

        return $this->apiUser;
    }

    protected function decodeJson(Request $request): array
    {
        try {
            $payload = $request->toArray();
        } catch (\JsonException) {
            throw new \InvalidArgumentException('Invalid JSON payload.');
        }

        if (!is_array($payload)) {
            throw new \InvalidArgumentException('JSON payload must be an object.');
        }

        return $payload;
    }
}
