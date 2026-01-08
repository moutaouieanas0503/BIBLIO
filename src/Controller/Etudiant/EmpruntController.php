<?php

namespace App\Controller\Etudiant;

use App\Entity\Emprunt;
use App\Entity\Livre;
use App\Repository\EmpruntRepository;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class EmpruntController extends AbstractController
{
    #[Route('/etudiant/emprunts', name: 'etudiant_emprunts', methods: ['GET'])]
    public function historique(EmpruntRepository $repo): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        $emprunts = $repo->findBy(['user' => $user], ['id' => 'DESC']);

        return $this->render('etudiant/emprunt/index.html.twig', [
            'emprunts' => $emprunts,
        ]);
    }

    /**
     * 1) Page formulaire : l'étudiant choisit la date prévue
     */
    #[Route('/etudiant/emprunter/{id}', name: 'etudiant_emprunter_form', methods: ['GET'])]
    public function emprunterForm(Livre $livre): Response
    {
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_login');
        }

        if (!$livre->isDisponible()) {
            $this->addFlash('danger', 'Ce livre est indisponible.');
            return $this->redirectToRoute('etudiant_catalogue');
        }

        // Date min : demain
        $minDate = (new DateTimeImmutable('tomorrow'))->format('Y-m-d');

        return $this->render('etudiant/emprunt/emprunter.html.twig', [
            'livre' => $livre,
            'minDate' => $minDate,
        ]);
    }

    /**
     * 2) Validation + Enregistrement de l’emprunt (POST)
     */
    #[Route('/etudiant/emprunter/{id}', name: 'etudiant_emprunter', methods: ['POST'])]
    public function emprunter(Livre $livre, EntityManagerInterface $em, Request $request): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        // CSRF
        if (!$this->isCsrfTokenValid('emprunter'.$livre->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        // Livre déjà emprunté
        if (!$livre->isDisponible()) {
            $this->addFlash('danger', 'Ce livre est indisponible.');
            return $this->redirectToRoute('etudiant_catalogue');
        }

        // Date prévue choisie par l’étudiant
        $dateStr = (string) $request->request->get('date_retour_prevue', '');
        if ($dateStr === '') {
            $this->addFlash('danger', 'Veuillez choisir une date de retour prévue.');
            return $this->redirectToRoute('etudiant_emprunter_form', ['id' => $livre->getId()]);
        }

        $dateRetourPrevue = DateTimeImmutable::createFromFormat('Y-m-d', $dateStr);
        if (!$dateRetourPrevue) {
            $this->addFlash('danger', 'Date invalide.');
            return $this->redirectToRoute('etudiant_emprunter_form', ['id' => $livre->getId()]);
        }

        // Validation : au moins demain
        $tomorrow = new DateTimeImmutable('tomorrow');
        if ($dateRetourPrevue < $tomorrow) {
            $this->addFlash('danger', 'La date prévue doit être au moins à partir de demain.');
            return $this->redirectToRoute('etudiant_emprunter_form', ['id' => $livre->getId()]);
        }

        // Option : limiter à max 30 jours (tu peux supprimer si tu veux)
        $max = (new DateTimeImmutable('today'))->modify('+30 days');
        if ($dateRetourPrevue > $max) {
            $this->addFlash('danger', 'La date prévue ne doit pas dépasser 30 jours.');
            return $this->redirectToRoute('etudiant_emprunter_form', ['id' => $livre->getId()]);
        }

        $emprunt = new Emprunt();
        $emprunt->setUser($user);
        $emprunt->setLivre($livre);
        $emprunt->setDateEmprunt(new DateTimeImmutable());
        $emprunt->setDateRetourPrevue($dateRetourPrevue); // ✅ tâche : date prévue donnée par étudiant
        $emprunt->setDateRetour(null);
        $emprunt->setStatus('en_cours');

        // Livre devient indisponible
        $livre->setDisponible(false);

        $em->persist($emprunt);
        $em->flush();

        $this->addFlash('success', 'Emprunt effectué. Date prévue enregistrée.');
        return $this->redirectToRoute('etudiant_emprunts');
    }

    /**
     * Retour (rendre) du livre
     */
    #[Route('/etudiant/rendre/{id}', name: 'etudiant_rendre', methods: ['POST'])]
    public function rendre(int $id, EmpruntRepository $repo, EntityManagerInterface $em, Request $request): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        $emprunt = $repo->find($id);
        if (!$emprunt) {
            throw $this->createNotFoundException('Emprunt introuvable');
        }

        // Sécurité : l'étudiant ne peut rendre que SON emprunt
        if ($emprunt->getUser()->getId() !== $user->getId()) {
            throw $this->createAccessDeniedException('Accès refusé');
        }

        // CSRF
        if (!$this->isCsrfTokenValid('rendre'.$emprunt->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF invalide');
        }

        if ($emprunt->getStatus() === 'rendu') {
            $this->addFlash('info', 'Ce livre est déjà rendu.');
            return $this->redirectToRoute('etudiant_emprunts');
        }

        $emprunt->setDateRetour(new DateTimeImmutable());
        $emprunt->setStatus('rendu');

        $livre = $emprunt->getLivre();
        if ($livre) {
            $livre->setDisponible(true);
        }

        $em->flush();

        $this->addFlash('success', 'Livre rendu avec succès.');
        return $this->redirectToRoute('etudiant_emprunts');
    }
}
