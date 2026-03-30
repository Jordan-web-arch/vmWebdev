<?php

namespace App\Controller\Api;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class ApiRootController extends AbstractController
{
    #[Route('/api', name: 'api_root', methods: ['GET'])]
    public function index(): JsonResponse
    {
        return $this->json([
            'message' => 'JordanCatering API is running.',
            'auth' => [
                'login' => '/api/auth/login',
                'type' => 'Bearer JWT',
            ],
            'endpoints' => [
                '/api/customers',
                '/api/bookings',
                '/api/menus',
                '/api/users',
            ],
        ]);
    }
}
