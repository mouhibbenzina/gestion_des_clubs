<?php

namespace App\Controller;

use App\Repository\ClubMemberRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/president', name: 'president_')]
class PresidentController extends AbstractController
{
    #[Route('/dashboard', name: 'dashboard')]
    public function dashboard(ClubMemberRepository $clubMemberRepo): Response
    {
        $user = $this->getUser();
        $memberships = $clubMemberRepo->findBy(['user' => $user, 'role' => 'President']);
        $memberClubIds = [];
        $clubs = [];
        foreach ($memberships as $m) {
            $club = $m->getClub();
            $memberClubIds[] = $club->getId();
            $clubs[] = $club;
        }
        foreach ($user->getClubs() as $club) {
            if (!in_array($club->getId(), $memberClubIds) && $club->getStatus() === 'active') {
                $clubs[] = $club;
            }
        }

        $eventsByClub = [];
        foreach ($clubs as $club) {
            $eventsByClub[] = [
                'club' => $club,
                'events' => $club->getEvenements(),
            ];
        }

        return $this->render('president/dashboard.html.twig', [
            'clubs' => $clubs,
            'eventsByClub' => $eventsByClub,
        ]);
    }
}
