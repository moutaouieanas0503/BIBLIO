<?php

namespace App\Controller\Admin;

use App\Repository\EmpruntRepository;
use DateInterval;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/emprunts')]
class EmpruntController extends AbstractController
{
    #[Route('/', name: 'admin_emprunts_index', methods: ['GET'])]
    public function index(EmpruntRepository $repo, EntityManagerInterface $em): Response
    {
        $emprunts = $repo->findBy([], ['id' => 'DESC']);

        // Règle : retard si en_cours et dateEmprunt + 14 jours < today
        $today = new DateTimeImmutable('today');
        $delai = new DateInterval('P14D');

        $changed = false;

        foreach ($emprunts as $e) {
            if ($e->getStatus() === 'en_cours' && $e->getDateEmprunt()) {
                $limite = $e->getDateEmprunt()->add($delai);

                if ($limite < $today) {
                    $e->setStatus('retard');
                    $changed = true;
                }
            }
        }

        if ($changed) {
            $em->flush();
        }

        return $this->render('admin/emprunt/index.html.twig', [
            'emprunts' => $emprunts,
        ]);
    }
}
