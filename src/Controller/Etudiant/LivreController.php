<?php

namespace App\Controller\Etudiant;

use App\Repository\LivreRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class LivreController extends AbstractController
{
    #[Route('/etudiant/catalogue', name: 'etudiant_catalogue', methods: ['GET'])]
    public function index(Request $request, LivreRepository $livreRepository): Response
    {
        $q = trim((string) $request->query->get('q', ''));

        if ($q !== '') {
            $livres = $livreRepository->createQueryBuilder('l')
                ->where('l.titre LIKE :q OR l.auteur LIKE :q OR l.isbn LIKE :q OR l.categorie LIKE :q')
                ->setParameter('q', '%'.$q.'%')
                ->orderBy('l.titre', 'ASC')
                ->getQuery()
                ->getResult();
        } else {
            $livres = $livreRepository->findBy([], ['titre' => 'ASC']);
        }

        return $this->render('etudiant/livre/index.html.twig', [
            'livres' => $livres,
            'q' => $q,
        ]);
    }
}
