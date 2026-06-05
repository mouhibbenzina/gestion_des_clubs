<?php

namespace App\Controller;

use App\Entity\Club;
use App\Entity\ClubMember;
use App\Entity\Recrutement;
use App\Form\RecrutementType;
use App\Repository\RecrutementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/recrutement')]
class RecrutementController extends AbstractController
{
    #[Route('/', name: 'recrutement_index')]
    public function index(RecrutementRepository $repo, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        $manageableIds = [];

        if ($user && !$this->isGranted('ROLE_ADMIN')) {
            $presidentClubs = $em->getRepository(ClubMember::class)->findBy([
                'user' => $user,
                'role' => 'President',
            ]);
            $presidentClubIds = array_map(fn($m) => $m->getClub()->getId(), $presidentClubs);
            foreach ($user->getClubs() as $club) {
                $presidentClubIds[] = $club->getId();
            }
            $recrutements = $repo->findAll();
            foreach ($recrutements as $r) {
                if ($r->getClub() && in_array($r->getClub()->getId(), array_unique($presidentClubIds))) {
                    $manageableIds[] = $r->getId();
                }
            }
        } elseif ($user && $this->isGranted('ROLE_ADMIN')) {
            $recrutements = $repo->findAll();
            $manageableIds = array_map(fn($r) => $r->getId(), $recrutements);
        } else {
            $recrutements = $repo->findAll();
        }

        return $this->render('recrutement/index.html.twig', [
            'recrutements' => $recrutements,
            'manageableIds' => $manageableIds,
        ]);
    }

    #[Route('/new', name: 'recrutement_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        $clubs = $em->getRepository(Club::class)->findBy(['status' => 'active']);
        $isPresident = $user && ($em->getRepository(ClubMember::class)->findOneBy([
            'user' => $user,
            'role' => 'President',
        ]) || $user->getClubs()->count() > 0);
        if (!$user || (!$this->isGranted('ROLE_ADMIN') && !$isPresident)) {
            $this->addFlash('error', 'Accès refusé.');
            return $this->redirectToRoute('recrutement_index');
        }

        $recrutement = new Recrutement();
        $form = $this->createForm(RecrutementType::class, $recrutement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($recrutement);
            $em->flush();
            $this->addFlash('success', 'Offre de recrutement créée !');
            return $this->redirectToRoute($this->isGranted('ROLE_ADMIN') ? 'recrutement_index' : 'president_dashboard');
        }

        return $this->render('recrutement/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'recrutement_show')]
    public function show(Recrutement $recrutement, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        $canManage = false;

        if ($user && $this->isGranted('ROLE_ADMIN')) {
            $canManage = true;
        } elseif ($user) {
            $club = $recrutement->getClub();
            $member = $club ? $em->getRepository(ClubMember::class)->findOneBy([
                'user' => $user,
                'club' => $club,
                'role' => 'President',
            ]) : null;
            $canManage = $member !== null || ($club && $user === $club->getProposedBy());
        }

        return $this->render('recrutement/show.html.twig', [
            'recrutement' => $recrutement,
            'canManage' => $canManage,
        ]);
    }

    #[Route('/{id}/edit', name: 'recrutement_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Recrutement $recrutement, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        $club = $recrutement->getClub();
        $isPresident = $club && $user && ($em->getRepository(ClubMember::class)->findOneBy([
            'user' => $user,
            'club' => $club,
            'role' => 'President',
        ]) || $user === $club->getProposedBy());
        if (!$user || (!$this->isGranted('ROLE_ADMIN') && !$isPresident)) {
            $this->addFlash('error', 'Accès refusé.');
            return $this->redirectToRoute('recrutement_index');
        }

        $form = $this->createForm(RecrutementType::class, $recrutement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Offre modifiée !');
            return $this->redirectToRoute($this->isGranted('ROLE_ADMIN') ? 'recrutement_index' : 'president_dashboard');
        }

        return $this->render('recrutement/edit.html.twig', [
            'form' => $form->createView(),
            'recrutement' => $recrutement,
        ]);
    }

    #[Route('/{id}/delete', name: 'recrutement_delete', methods: ['POST'])]
    public function delete(Request $request, Recrutement $recrutement, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        $club = $recrutement->getClub();
        $isPresident = $club && $user && ($em->getRepository(ClubMember::class)->findOneBy([
            'user' => $user,
            'club' => $club,
            'role' => 'President',
        ]) || $user === $club->getProposedBy());
        if (!$user || (!$this->isGranted('ROLE_ADMIN') && !$isPresident)) {
            $this->addFlash('error', 'Accès refusé.');
            return $this->redirectToRoute('recrutement_index');
        }

        if ($this->isCsrfTokenValid('delete'.$recrutement->getId(), $request->request->get('_token'))) {
            $em->remove($recrutement);
            $em->flush();
            $this->addFlash('success', 'Offre supprimée !');
        }
        return $this->redirectToRoute($this->isGranted('ROLE_ADMIN') ? 'recrutement_index' : 'president_dashboard');
    }
}