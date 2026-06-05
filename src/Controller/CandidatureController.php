<?php

namespace App\Controller;

use App\Entity\Candidature;
use App\Form\CandidatureType;
use App\Repository\CandidatureRepository;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/candidature')]
class CandidatureController extends AbstractController
{
    #[Route('/', name: 'candidature_index')]
    public function index(CandidatureRepository $repo): Response
    {
        $user = $this->getUser();
        $candidatures = $user && $this->isGranted('ROLE_ADMIN')
            ? $repo->findAll()
            : ($user ? $repo->findBy(['user' => $user]) : []);

        return $this->render('candidature/index.html.twig', [
            'candidatures' => $candidatures,
        ]);
    }

    #[Route('/new/{recrutementId}', name: 'candidature_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, int $recrutementId, NotificationService $notif): Response
    {
        $recrutement = $em->getRepository(\App\Entity\Recrutement::class)->find($recrutementId);
        $candidature = new Candidature();
        $candidature->setRecrutement($recrutement);
        $candidature->setUser($this->getUser());

        $form = $this->createForm(CandidatureType::class, $candidature);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $cvFile = $form->get('cvFile')->getData();
            if ($cvFile) {
                $newFilename = uniqid().'.'.$cvFile->guessExtension();
                $cvFile->move($this->getParameter('cv_directory'), $newFilename);
                $candidature->setCvFilename($newFilename);
            }

            $em->persist($candidature);
            $em->flush();

            $president = $recrutement->getClub()->getProposedBy();
            $notif->create($president, 'candidature', 'Nouvelle candidature de ' . $this->getUser()->getPrenom() . ' ' . $this->getUser()->getNom() . ' pour ' . $recrutement->getTitre(), $this->generateUrl('candidature_index'));

            $this->addFlash('success', 'Candidature soumise !');
            return $this->redirectToRoute('recrutement_index');
        }

        return $this->render('candidature/new.html.twig', [
            'form' => $form->createView(),
            'recrutement' => $recrutement,
        ]);
    }

    #[Route('/{id}/status/{status}', name: 'candidature_status', methods: ['POST'])]
    public function updateStatus(Request $request, Candidature $candidature, string $status, EntityManagerInterface $em, NotificationService $notif): Response
    {
        $user = $this->getUser();
        $recrutement = $candidature->getRecrutement();
        if (!$user || !$recrutement) {
            $this->addFlash('error', 'Accès refusé.');
            return $this->redirectToRoute('candidature_index');
        }

        $club = $recrutement->getClub();
        $isOwner = $club && $user === $club->getProposedBy();

        if (!$this->isGranted('ROLE_ADMIN') && !$isOwner) {
            $this->addFlash('error', 'Accès refusé.');
            return $this->redirectToRoute('candidature_index');
        }

        $candidature->setStatus($status);
        $em->flush();

        $notif->create($candidature->getUser(), 'candidature', 'Votre candidature pour "' . $candidature->getRecrutement()->getTitre() . '" est maintenant : ' . $status, $this->generateUrl('candidature_index'));

        $this->addFlash('success', 'Statut mis à jour !');

        $referer = $request->headers->get('referer');
        if ($referer) {
            return $this->redirect($referer);
        }
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('candidature_index');
        }
        return $this->redirectToRoute('president_dashboard');
    }

    #[Route('/{id}/delete', name: 'candidature_delete', methods: ['POST'])]
    public function delete(Request $request, Candidature $candidature, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        if (!$user || ($candidature->getUser() !== $user && !$this->isGranted('ROLE_ADMIN'))) {
            $this->addFlash('error', 'Accès refusé.');
            return $this->redirectToRoute('candidature_index');
        }

        if ($this->isCsrfTokenValid('delete'.$candidature->getId(), $request->request->get('_token'))) {
            $em->remove($candidature);
            $em->flush();
        }
        return $this->redirectToRoute('candidature_index');
    }
}