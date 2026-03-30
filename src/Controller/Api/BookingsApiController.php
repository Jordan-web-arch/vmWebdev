<?php

namespace App\Controller\Api;

use App\Entity\Bookings;
use App\Entity\Menus;
use App\Repository\BookingsRepository;
use App\Repository\MenusRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/bookings')]
final class BookingsApiController extends BaseApiController
{
    #[Route('', name: 'api_bookings_index', methods: ['GET'])]
    public function index(Request $request, BookingsRepository $bookingsRepository): JsonResponse
    {
        if ($unauthorizedResponse = $this->ensureAuthenticated($request)) {
            return $unauthorizedResponse;
        }

        $bookings = $bookingsRepository->findBy([], ['id' => 'DESC']);

        return $this->json(array_map(
            fn (Bookings $booking): array => $this->serializeBooking($booking),
            $bookings
        ));
    }

    #[Route('/{id}', name: 'api_bookings_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Request $request, Bookings $booking): JsonResponse
    {
        if ($unauthorizedResponse = $this->ensureAuthenticated($request)) {
            return $unauthorizedResponse;
        }

        return $this->json($this->serializeBooking($booking));
    }

    #[Route('', name: 'api_bookings_create', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $entityManager,
        BookingsRepository $bookingsRepository,
        MenusRepository $menusRepository
    ): JsonResponse {
        if ($unauthorizedResponse = $this->ensureAuthenticated($request)) {
            return $unauthorizedResponse;
        }

        try {
            $payload = $this->decodeJson($request);
            $booking = new Bookings();

            $lastBooking = $bookingsRepository->findOneBy([], ['booking_id' => 'DESC']);
            $nextBookingId = $lastBooking ? $lastBooking->getBookingId() + 1 : 1001;
            $booking->setBookingId($nextBookingId);

            $this->hydrateBooking($booking, $payload, $menusRepository, false);

            $entityManager->persist($booking);
            $entityManager->flush();
        } catch (\InvalidArgumentException $exception) {
            return $this->json([
                'message' => $exception->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }

        return $this->json($this->serializeBooking($booking), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_bookings_update', requirements: ['id' => '\d+'], methods: ['PUT', 'PATCH'])]
    public function update(
        Request $request,
        Bookings $booking,
        EntityManagerInterface $entityManager,
        MenusRepository $menusRepository
    ): JsonResponse {
        if ($unauthorizedResponse = $this->ensureAuthenticated($request)) {
            return $unauthorizedResponse;
        }

        try {
            $payload = $this->decodeJson($request);
            $this->hydrateBooking($booking, $payload, $menusRepository, true);
            $entityManager->flush();
        } catch (\InvalidArgumentException $exception) {
            return $this->json([
                'message' => $exception->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }

        return $this->json($this->serializeBooking($booking));
    }

    #[Route('/{id}', name: 'api_bookings_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function delete(Request $request, Bookings $booking, EntityManagerInterface $entityManager): JsonResponse
    {
        if ($unauthorizedResponse = $this->ensureAuthenticated($request)) {
            return $unauthorizedResponse;
        }

        $entityManager->remove($booking);
        $entityManager->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    private function hydrateBooking(
        Bookings $booking,
        array $payload,
        MenusRepository $menusRepository,
        bool $partialUpdate
    ): void {
        $requiredFields = ['event_type', 'event_date', 'event_location', 'status'];
        if (!$partialUpdate) {
            foreach ($requiredFields as $requiredField) {
                if (!array_key_exists($requiredField, $payload) || $payload[$requiredField] === '') {
                    throw new \InvalidArgumentException(sprintf('Field "%s" is required.', $requiredField));
                }
            }
        }

        if (array_key_exists('event_type', $payload)) {
            $booking->setEventType((string) $payload['event_type']);
        }
        if (array_key_exists('event_location', $payload)) {
            $booking->setEventLocation((string) $payload['event_location']);
        }
        if (array_key_exists('status', $payload)) {
            $booking->setStatus((string) $payload['status']);
        } elseif (!$partialUpdate && !$booking->getStatus()) {
            $booking->setStatus('pending');
        }

        if (array_key_exists('event_date', $payload)) {
            try {
                $booking->setEventDate(new \DateTime((string) $payload['event_date']));
            } catch (\Exception) {
                throw new \InvalidArgumentException('Field "event_date" must be a valid date/time.');
            }
        }

        if (array_key_exists('created_at', $payload) && $payload['created_at'] !== null && $payload['created_at'] !== '') {
            try {
                $booking->setCreatedAt(new \DateTime((string) $payload['created_at']));
            } catch (\Exception) {
                throw new \InvalidArgumentException('Field "created_at" must be a valid date/time.');
            }
        } elseif (!$partialUpdate && !$booking->getCreatedAt()) {
            $booking->setCreatedAt(new \DateTime());
        }

        if (array_key_exists('menu_ids', $payload)) {
            if (!is_array($payload['menu_ids'])) {
                throw new \InvalidArgumentException('Field "menu_ids" must be an array.');
            }

            foreach ($booking->getMenuId()->toArray() as $menu) {
                $booking->removeMenuId($menu);
            }

            foreach ($payload['menu_ids'] as $menuIdValue) {
                $menuId = (int) $menuIdValue;
                $menu = $menusRepository->find($menuId);
                if (!$menu instanceof Menus) {
                    throw new \InvalidArgumentException(sprintf('Menu with id %d was not found.', $menuId));
                }

                $booking->addMenuId($menu);
            }
        }
    }

    private function serializeBooking(Bookings $booking): array
    {
        return [
            'id' => $booking->getId(),
            'booking_id' => $booking->getBookingId(),
            'event_type' => $booking->getEventType(),
            'event_date' => $booking->getEventDate()?->format(DATE_ATOM),
            'event_location' => $booking->getEventLocation(),
            'status' => $booking->getStatus(),
            'created_at' => $booking->getCreatedAt()?->format(DATE_ATOM),
            'menu_ids' => array_map(
                static fn (Menus $menu): ?int => $menu->getId(),
                $booking->getMenuId()->toArray()
            ),
        ];
    }
}
