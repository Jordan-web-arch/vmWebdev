<?php

namespace App\Controller;

use App\Repository\ActivityLogRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ActivityLogController extends AbstractController
{
    #[Route('/activity-logs', name: 'app_activity_logs')]
    public function index(ActivityLogRepository $repo): Response
    {
        // Admin only
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $logs = $repo->findAll();

        return $this->render('activity_logs/index.html.twig', [
            'logs' => $logs,
        ]);
    }
}

