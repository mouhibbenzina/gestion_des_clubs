<?php

namespace App\Controller;

use App\Entity\Club;
use App\Entity\User;
use App\Repository\ClubRepository;
use App\Repository\EvenementRepository;
use App\Repository\UserRepository;
use App\Repository\ParticipationRepository;
use App\Repository\ReclamationRepository;
use App\Repository\RecrutementRepository;
use App\Repository\FeedbackRepository;
use App\Repository\CandidatureRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin', name: 'admin_')]
class AdminController extends AbstractController
{
    #[Route('/dashboard', name: 'dashboard')]
    public function dashboard(
        UserRepository $userRepo,
        ClubRepository $clubRepo,
        EvenementRepository $eventRepo,
        ParticipationRepository $participationRepo,
        ReclamationRepository $reclamationRepo,
        RecrutementRepository $recrutementRepo,
        FeedbackRepository $feedbackRepo,
        CandidatureRepository $candidatureRepo,
    ): Response {
        $activeClubs   = $clubRepo->findBy(['status' => 'active']);
        $pendingClubs  = $clubRepo->findBy(['status' => 'pending']);
        $rejectedClubs = $clubRepo->findBy(['status' => 'rejected']);

        return $this->render('admin/dashboard.html.twig', [
            'etudiants'           => $userRepo->findByRole('ROLE_USER'),
            'presidents'          => $userRepo->findByRole('ROLE_PRESIDENT'),
            'responsables'        => $userRepo->findByRole('ROLE_RESPONSABLE'),
            'admins'              => $userRepo->findByRole('ROLE_ADMIN'),
            'allUsers'            => $userRepo->findAll(),
            'pendingClubs'        => $pendingClubs,
            'pendingEvents'       => $eventRepo->findBy(['status' => 'pending']),
            'totalUsers'          => $userRepo->count([]),
            'activeClubs'         => $activeClubs,
            'rejectedClubs'       => $rejectedClubs,
            'totalClubs'          => $clubRepo->count([]),
            'totalEvents'         => $eventRepo->countAll(),
            'upcomingEvents'      => $eventRepo->countUpcoming(),
            'ongoingEvents'       => $eventRepo->countOngoing(),
            'pastEvents'          => $eventRepo->countPast(),
            'totalParticipations' => $participationRepo->count([]),
            'totalReclamations'   => $reclamationRepo->count([]),
            'pendingReclamations' => $reclamationRepo->count(['status' => 'pending']),
            'openRecrutements'    => $recrutementRepo->count(['status' => 'open']),
            'closedRecrutements'  => $recrutementRepo->count(['status' => 'closed']),
            'totalFeedbacks'      => $feedbackRepo->count([]),
            'pendingCandidatures' => $candidatureRepo->count(['status' => 'pending']),
            'acceptedCandidatures' => $candidatureRepo->count(['status' => 'accepted']),
            'rejectedCandidatures' => $candidatureRepo->count(['status' => 'rejected']),
            'topRatedEvents'      => $eventRepo->findTopRated(10),
            'mostActiveClubs'     => $clubRepo->findMostActive(10),
        ]);
    }

    #[Route('/user/new/{role}', name: 'user_new')]
    public function newUser(string $role, Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher): Response
    {
        if ($request->isMethod('POST')) {
            $user = new User();
            $user->setNom($request->request->get('nom'));
            $user->setPrenom($request->request->get('prenom'));
            $user->setEmail($request->request->get('email'));
            $user->setPassword($hasher->hashPassword($user, $request->request->get('password')));
            $user->setMatricule($request->request->get('matricule'));
            $user->setRoles([match($role) {
                'president'   => 'ROLE_PRESIDENT',
                'responsable' => 'ROLE_RESPONSABLE',
                'admin'       => 'ROLE_ADMIN',
                default       => 'ROLE_USER',
            }]);

            $em->persist($user);
            $em->flush();

            $this->addFlash('success', 'Utilisateur créé avec succès.');
            return $this->redirectToRoute('admin_dashboard');
        }

        return $this->render('admin/user_form.html.twig', ['role' => $role]);
    }

    #[Route('/user/{id}/delete', name: 'user_delete', methods: ['POST'])]
    public function deleteUser(User $user, EntityManagerInterface $em): Response
    {
        $em->remove($user);
        $em->flush();
        $this->addFlash('success', 'Utilisateur supprimé.');
        return $this->redirectToRoute('admin_dashboard');
    }

    #[Route('/user/assign-role', name: 'user_assign_role', methods: ['POST'])]
    public function assignRole(Request $request, EntityManagerInterface $em, UserRepository $repo): Response
    {
        if (!$this->isCsrfTokenValid('assign-role', $request->request->get('_token'))) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('admin_dashboard');
        }

        $userId = $request->request->get('user_id');
        $roleKey = $request->request->get('role');
        $user = $repo->find($userId);

        if (!$user || !$roleKey) {
            $this->addFlash('error', 'Utilisateur ou rôle invalide.');
            return $this->redirectToRoute('admin_dashboard');
        }

        $roleMap = [
            'president'   => 'ROLE_PRESIDENT',
            'responsable' => 'ROLE_RESPONSABLE',
            'admin'       => 'ROLE_ADMIN',
            'etudiant'    => 'ROLE_USER',
        ];

        if (!isset($roleMap[$roleKey])) {
            $this->addFlash('error', 'Rôle invalide.');
            return $this->redirectToRoute('admin_dashboard');
        }

        $user->setRoles([$roleMap[$roleKey]]);
        $em->flush();

        $this->addFlash('success', sprintf('%s %s est maintenant %s.', $user->getPrenom(), $user->getNom(), $roleKey));
        return $this->redirectToRoute('admin_dashboard');
    }
}
