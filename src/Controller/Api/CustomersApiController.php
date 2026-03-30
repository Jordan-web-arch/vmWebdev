<?php

namespace App\Controller\Api;

use App\Entity\Customers;
use App\Repository\CustomersRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/customers')]
final class CustomersApiController extends BaseApiController
{
    #[Route('', name: 'api_customers_index', methods: ['GET'])]
    public function index(Request $request, CustomersRepository $customersRepository): JsonResponse
    {
        if ($unauthorizedResponse = $this->ensureAuthenticated($request)) {
            return $unauthorizedResponse;
        }

        $customers = $customersRepository->findBy([], ['id' => 'DESC']);

        return $this->json(array_map(
            fn (Customers $customer): array => $this->serializeCustomer($customer),
            $customers
        ));
    }

    #[Route('/{id}', name: 'api_customers_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Request $request, Customers $customer): JsonResponse
    {
        if ($unauthorizedResponse = $this->ensureAuthenticated($request)) {
            return $unauthorizedResponse;
        }

        return $this->json($this->serializeCustomer($customer));
    }

    #[Route('', name: 'api_customers_create', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $entityManager,
        CustomersRepository $customersRepository
    ): JsonResponse {
        if ($unauthorizedResponse = $this->ensureAuthenticated($request)) {
            return $unauthorizedResponse;
        }

        try {
            $payload = $this->decodeJson($request);
            $customer = new Customers();

            $lastCustomer = $customersRepository->findOneBy([], ['customer_id' => 'DESC']);
            $nextCustomerId = $lastCustomer ? $lastCustomer->getCustomerId() + 1 : 1001;
            $customer->setCustomerId($nextCustomerId);

            $this->hydrateCustomer($customer, $payload, false);

            $entityManager->persist($customer);
            $entityManager->flush();
        } catch (\InvalidArgumentException $exception) {
            return $this->json([
                'message' => $exception->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }

        return $this->json($this->serializeCustomer($customer), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_customers_update', requirements: ['id' => '\d+'], methods: ['PUT', 'PATCH'])]
    public function update(Request $request, Customers $customer, EntityManagerInterface $entityManager): JsonResponse
    {
        if ($unauthorizedResponse = $this->ensureAuthenticated($request)) {
            return $unauthorizedResponse;
        }

        try {
            $payload = $this->decodeJson($request);
            $this->hydrateCustomer($customer, $payload, true);
            $entityManager->flush();
        } catch (\InvalidArgumentException $exception) {
            return $this->json([
                'message' => $exception->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }

        return $this->json($this->serializeCustomer($customer));
    }

    #[Route('/{id}', name: 'api_customers_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function delete(Request $request, Customers $customer, EntityManagerInterface $entityManager): JsonResponse
    {
        if ($unauthorizedResponse = $this->ensureAuthenticated($request)) {
            return $unauthorizedResponse;
        }

        $entityManager->remove($customer);
        $entityManager->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    private function hydrateCustomer(Customers $customer, array $payload, bool $partialUpdate): void
    {
        $requiredFields = ['name', 'contact_number', 'email', 'address', 'customer_type'];
        if (!$partialUpdate) {
            foreach ($requiredFields as $requiredField) {
                if (!array_key_exists($requiredField, $payload) || $payload[$requiredField] === '') {
                    throw new \InvalidArgumentException(sprintf('Field "%s" is required.', $requiredField));
                }
            }
        }

        if (array_key_exists('name', $payload)) {
            $customer->setName((string) $payload['name']);
        }
        if (array_key_exists('contact_number', $payload)) {
            $customer->setContactNumber((string) $payload['contact_number']);
        }
        if (array_key_exists('email', $payload)) {
            $customer->setEmail((string) $payload['email']);
        }
        if (array_key_exists('address', $payload)) {
            $customer->setAddress((string) $payload['address']);
        }
        if (array_key_exists('customer_type', $payload)) {
            $customer->setCustomerType((string) $payload['customer_type']);
        }
        if (array_key_exists('status', $payload)) {
            $customer->setStatus((string) $payload['status']);
        } elseif (!$partialUpdate && !$customer->getStatus()) {
            $customer->setStatus('active');
        }

        if (array_key_exists('created_at', $payload) && $payload['created_at'] !== null && $payload['created_at'] !== '') {
            try {
                $customer->setCreatedAt(new \DateTime((string) $payload['created_at']));
            } catch (\Exception) {
                throw new \InvalidArgumentException('Field "created_at" must be a valid date/time.');
            }
        } elseif (!$partialUpdate && !$customer->getCreatedAt()) {
            $customer->setCreatedAt(new \DateTime());
        }
    }

    private function serializeCustomer(Customers $customer): array
    {
        return [
            'id' => $customer->getId(),
            'customer_id' => $customer->getCustomerId(),
            'name' => $customer->getName(),
            'contact_number' => $customer->getContactNumber(),
            'email' => $customer->getEmail(),
            'address' => $customer->getAddress(),
            'customer_type' => $customer->getCustomerType(),
            'status' => $customer->getStatus(),
            'created_at' => $customer->getCreatedAt()?->format(DATE_ATOM),
        ];
    }
}
