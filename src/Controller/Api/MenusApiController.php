<?php

namespace App\Controller\Api;

use App\Entity\Menus;
use App\Entity\User;
use App\Repository\MenusRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/menus')]
final class MenusApiController extends BaseApiController
{
    #[Route('', name: 'api_menus_index', methods: ['GET'])]
    public function index(Request $request, MenusRepository $menusRepository): JsonResponse
    {
        if ($response = $this->ensureAuthenticated($request)) {
            return $response;
        }
        if ($response = $this->ensureAnyRole(['ROLE_ADMIN', 'ROLE_STAFF'])) {
            return $response;
        }

        $menus = $menusRepository->findBy([], ['id' => 'DESC']);

        return $this->json(array_map(
            fn (Menus $menu): array => $this->serializeMenu($menu),
            $menus
        ));
    }

    #[Route('/{id}', name: 'api_menus_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Request $request, Menus $menu): JsonResponse
    {
        if ($response = $this->ensureAuthenticated($request)) {
            return $response;
        }
        if ($response = $this->ensureAnyRole(['ROLE_ADMIN', 'ROLE_STAFF'])) {
            return $response;
        }

        return $this->json($this->serializeMenu($menu));
    }

    #[Route('', name: 'api_menus_create', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $entityManager,
        MenusRepository $menusRepository
    ): JsonResponse {
        if ($response = $this->ensureAuthenticated($request)) {
            return $response;
        }
        if ($response = $this->ensureAnyRole(['ROLE_ADMIN', 'ROLE_STAFF'])) {
            return $response;
        }

        try {
            $payload = $this->decodeJson($request);
            $menu = new Menus();
            $menu->setCreatedBy($this->getApiUser());

            $lastMenu = $menusRepository->findOneBy([], ['menu_id' => 'DESC']);
            $nextMenuId = $lastMenu ? $lastMenu->getMenuId() + 1 : 1001;
            $menu->setMenuId($nextMenuId);

            $this->hydrateMenu($menu, $payload, false);

            $entityManager->persist($menu);
            $entityManager->flush();
        } catch (\InvalidArgumentException $exception) {
            return $this->json(['message' => $exception->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        return $this->json($this->serializeMenu($menu), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_menus_update', requirements: ['id' => '\d+'], methods: ['PUT', 'PATCH'])]
    public function update(Request $request, Menus $menu, EntityManagerInterface $entityManager): JsonResponse
    {
        if ($response = $this->ensureAuthenticated($request)) {
            return $response;
        }
        if ($response = $this->ensureAnyRole(['ROLE_ADMIN', 'ROLE_STAFF'])) {
            return $response;
        }

        try {
            $payload = $this->decodeJson($request);
            $this->hydrateMenu($menu, $payload, true);
            $entityManager->flush();
        } catch (\InvalidArgumentException $exception) {
            return $this->json(['message' => $exception->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        return $this->json($this->serializeMenu($menu));
    }

    #[Route('/{id}', name: 'api_menus_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function delete(Request $request, Menus $menu, EntityManagerInterface $entityManager): JsonResponse
    {
        if ($response = $this->ensureAuthenticated($request)) {
            return $response;
        }
        if ($response = $this->ensureAnyRole(['ROLE_ADMIN', 'ROLE_STAFF'])) {
            return $response;
        }

        $entityManager->remove($menu);
        $entityManager->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    private function hydrateMenu(Menus $menu, array $payload, bool $partialUpdate): void
    {
        $requiredFields = ['menu_name', 'menu_type', 'items', 'dietary_options', 'price_per_person'];
        if (!$partialUpdate) {
            foreach ($requiredFields as $requiredField) {
                if (!array_key_exists($requiredField, $payload) || $payload[$requiredField] === '') {
                    throw new \InvalidArgumentException(sprintf('Field "%s" is required.', $requiredField));
                }
            }
        }

        if (array_key_exists('menu_name', $payload)) {
            $menu->setMenuName((string) $payload['menu_name']);
        }
        if (array_key_exists('menu_type', $payload)) {
            $menu->setMenuType((string) $payload['menu_type']);
        }
        if (array_key_exists('items', $payload)) {
            $menu->setItems((string) $payload['items']);
        }
        if (array_key_exists('dietary_options', $payload)) {
            $menu->setDietaryOptions((string) $payload['dietary_options']);
        }
        if (array_key_exists('price_per_person', $payload)) {
            if (!is_numeric($payload['price_per_person'])) {
                throw new \InvalidArgumentException('Field "price_per_person" must be numeric.');
            }
            $menu->setPricePerPerson((float) $payload['price_per_person']);
        }

        if (array_key_exists('created_at', $payload) && $payload['created_at'] !== null && $payload['created_at'] !== '') {
            try {
                $menu->setCreatedAt(new \DateTime((string) $payload['created_at']));
            } catch (\Exception) {
                throw new \InvalidArgumentException('Field "created_at" must be a valid date/time.');
            }
        } elseif (!$partialUpdate && !$menu->getCreatedAt()) {
            $menu->setCreatedAt(new \DateTime());
        }
    }

    private function serializeMenu(Menus $menu): array
    {
        $creator = $menu->getCreatedBy();

        return [
            'id' => $menu->getId(),
            'menu_id' => $menu->getMenuId(),
            'menu_name' => $menu->getMenuName(),
            'menu_type' => $menu->getMenuType(),
            'items' => $menu->getItems(),
            'dietary_options' => $menu->getDietaryOptions(),
            'price_per_person' => $menu->getPricePerPerson(),
            'created_at' => $menu->getCreatedAt()?->format(DATE_ATOM),
            'created_by' => $creator instanceof User ? [
                'id' => $creator->getId(),
                'username' => $creator->getUserIdentifier(),
            ] : null,
        ];
    }
}
