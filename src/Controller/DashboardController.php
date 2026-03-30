<?php

namespace App\Controller;

use App\Repository\CustomersRepository;
use App\Repository\MenusRepository;
use App\Repository\BookingsRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_dashboard')]
    public function index(
        CustomersRepository $customersRepository,
        MenusRepository $menusRepository,
        BookingsRepository $bookingsRepository
    ): Response {
        // Count totals
        $totalCustomers = count($customersRepository->findAll());
        $totalMenus = count($menusRepository->findAll());
        $totalBookings = count($bookingsRepository->findAll());

        // Example: You can later calculate total revenue based on bookings
        $totalRevenue = 0;
        foreach ($bookingsRepository->findAll() as $booking) {
            // assuming booking entity has a "totalCost" or similar field
            if (method_exists($booking, 'getTotalCost')) {
                $totalRevenue += $booking->getTotalCost();
            }
        }

        return $this->render('dashboard/dashboard.html.twig', [
            'totalCustomers' => $totalCustomers,
            'totalMenus' => $totalMenus,
            'totalBookings' => $totalBookings,
            'totalRevenue' => $totalRevenue,
        ]);
    }
}
