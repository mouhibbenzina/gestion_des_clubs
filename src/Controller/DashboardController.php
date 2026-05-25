<?php

namespace App\Controller;

use App\Repository\ClubMemberRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/my', name: 'my_')]
class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'dashboard')]
    public function index(ClubMemberRepository $clubMemberRepo): Response
    {
        $user = $this->getUser();
        $clubMemberships = $clubMemberRepo->findBy(['user' => $user]);

        return $this->render('dashboard/my_dashboard.html.twig', [
            'clubMemberships' => $clubMemberships,
        ]);
    }
}
