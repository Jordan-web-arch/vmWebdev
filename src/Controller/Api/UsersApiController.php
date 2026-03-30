<?php

namespace App\Controller\Api;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/users')]
final class UsersApiController extends BaseApiController
{
    #[Route('', name: 'api_users_index', methods: ['GET'])]
    public function index(Request $request, UserRepository $userRepository): JsonResponse
    {
        if ($response = $this->ensureAuthenticated($request)) {
            return $response;
        }
        if ($response = $this->ensureAnyRole(['ROLE_ADMIN', 'ROLE_STAFF'])) {
            return $response;
        }

        return $this->json(array_map(
            fn (User $user): array => $this->serializeUser($user),
            $userRepository->findBy([], ['id' => 'DESC'])
        ));
    }

    #[Route('/{id}', name: 'api_users_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Request $request, User $user): JsonResponse
    {
        if ($response = $this->ensureAuthenticated($request)) {
            return $response;
        }
        if ($response = $this->ensureAnyRole(['ROLE_ADMIN', 'ROLE_STAFF'])) {
            return $response;
        }

        return $this->json($this->serializeUser($user));
    }

    #[Route('', name: 'api_users_create', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ): JsonResponse {
        if ($response = $this->ensureAuthenticated($request)) {
            return $response;
        }
        if ($response = $this->ensureAnyRole(['ROLE_ADMIN', 'ROLE_STAFF'])) {
            return $response;
        }

        $actor = $this->getApiUser();

        try {
            $payload = $this->decodeJson($request);
            $user = new User();
            $user->setCreatedBy($actor);

            $this->hydrateUser($user, $payload, $passwordHasher, false, $actor);

            $entityManager->persist($user);
            $entityManager->flush();
        } catch (\InvalidArgumentException $exception) {
            return $this->json(['message' => $exception->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        return $this->json($this->serializeUser($user), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_users_update', requirements: ['id' => '\d+'], methods: ['PUT', 'PATCH'])]
    public function update(
        Request $request,
        User $user,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ): JsonResponse {
        if ($response = $this->ensureAuthenticated($request)) {
            return $response;
        }
        if ($response = $this->ensureAnyRole(['ROLE_ADMIN', 'ROLE_STAFF'])) {
            return $response;
        }

        $actor = $this->getApiUser();
        if (!$this->canModifyUser($actor, $user)) {
            return $this->json(['message' => 'Forbidden.'], Response::HTTP_FORBIDDEN);
        }

        try {
            $payload = $this->decodeJson($request);
            $this->hydrateUser($user, $payload, $passwordHasher, true, $actor);
            $entityManager->flush();
        } catch (\InvalidArgumentException $exception) {
            return $this->json(['message' => $exception->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        return $this->json($this->serializeUser($user));
    }

    #[Route('/{id}', name: 'api_users_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function delete(Request $request, User $user, EntityManagerInterface $entityManager): JsonResponse
    {
        if ($response = $this->ensureAuthenticated($request)) {
            return $response;
        }
        if ($response = $this->ensureAnyRole(['ROLE_ADMIN', 'ROLE_STAFF'])) {
            return $response;
        }

        $actor = $this->getApiUser();
        if (!$this->canModifyUser($actor, $user)) {
            return $this->json(['message' => 'Forbidden.'], Response::HTTP_FORBIDDEN);
        }

        $entityManager->remove($user);
        $entityManager->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    private function canModifyUser(User $actor, User $targetUser): bool
    {
        if (in_array('ROLE_ADMIN', $actor->getRoles(), true)) {
            return true;
        }

        $creator = $targetUser->getCreatedBy();
        if (!$creator instanceof User) {
            return false;
        }

        if (in_array('ROLE_ADMIN', $creator->getRoles(), true)) {
            return false;
        }

        return $creator->getId() === $actor->getId();
    }

    private function hydrateUser(
        User $user,
        array $payload,
        UserPasswordHasherInterface $passwordHasher,
        bool $partialUpdate,
        User $actor
    ): void {
        if (!$partialUpdate && (!isset($payload['username']) || trim((string) $payload['username']) === '')) {
            throw new \InvalidArgumentException('Field "username" is required.');
        }

        if (array_key_exists('username', $payload)) {
            $user->setUsername(trim((string) $payload['username']));
        }

        if (array_key_exists('roles', $payload)) {
            if (!is_array($payload['roles'])) {
                throw new \InvalidArgumentException('Field "roles" must be an array of role strings.');
            }

            $roles = array_values(array_filter(array_map('strval', $payload['roles'])));
            if (in_array('ROLE_ADMIN', $roles, true) && !in_array('ROLE_ADMIN', $actor->getRoles(), true)) {
                throw new \InvalidArgumentException('Only admins can assign ROLE_ADMIN.');
            }

            $user->setRoles($roles);
        }

        if (array_key_exists('is_active', $payload)) {
            $user->setIsActive((bool) $payload['is_active']);
        } elseif (!$partialUpdate && $user->getId() === null) {
            $user->setIsActive(true);
        }

        $password = array_key_exists('password', $payload) ? (string) $payload['password'] : null;
        if (!$partialUpdate && ($password === null || $password === '')) {
            throw new \InvalidArgumentException('Field "password" is required.');
        }
        if ($password !== null && $password !== '') {
            $user->setPassword($passwordHasher->hashPassword($user, $password));
        }
    }

    private function serializeUser(User $user): array
    {
        $creator = $user->getCreatedBy();

        return [
            'id' => $user->getId(),
            'username' => $user->getUserIdentifier(),
            'roles' => $user->getRoles(),
            'is_active' => $user->getIsActive(),
            'created_by' => $creator instanceof User ? [
                'id' => $creator->getId(),
                'username' => $creator->getUserIdentifier(),
            ] : null,
        ];
    }
}
