<?php

namespace App\Controller\Admin;

use App\Repository\LivreRepository;
use App\Repository\EmpruntRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    #[Route('/admin', name: 'admin_dashboard')]
    public function index(
        LivreRepository $livreRepository,
        EmpruntRepository $empruntRepository
    ): Response {
        // Statistiques
        $totalLivres = $livreRepository->count([]);
        $livresEmpruntes = $livreRepository->count(['disponible' => false]);
        $retards = $empruntRepository->count(['status' => 'retard']);

        // Derniers emprunts en retard
        $dernierRetards = $empruntRepository->findBy(
            ['status' => 'retard'],
            ['id' => 'DESC'],
            5
        );

        return $this->render('admin/dashboard/index.html.twig', [
            'totalLivres' => $totalLivres,
            'livresEmpruntes' => $livresEmpruntes,
            'retards' => $retards,
            'dernierRetards' => $dernierRetards,
        ]);
    }
}
