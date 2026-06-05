<?php

namespace App\Controller;

use App\Entity\Feedback;
use App\Form\FeedbackType;
use App\Repository\FeedbackRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\ClubMemberRepository;

#[Route('/feedback')]
class FeedbackController extends AbstractController
{
    #[Route('/', name: 'feedback_index')]
    public function index(FeedbackRepository $repo, ClubMemberRepository $clubMemberRepo): Response
    {
        $user = $this->getUser();

        if (!$user) {
            $feedbacks = [];
        } elseif ($this->isGranted('ROLE_ADMIN')) {
            $feedbacks = $repo->findAll();
        } elseif ($this->isGranted('ROLE_PRESIDENT')) {
            $clubs = $user->getClubs();
            $feedbacks = $repo->createQueryBuilder('f')
                ->innerJoin('f.evenement', 'e')
                ->where('e.club IN (:clubs)')
                ->setParameter('clubs', $clubs)
                ->getQuery()
                ->getResult();
        } elseif ($this->isGranted('ROLE_RESPONSABLE')) {
            $clubMembers = $clubMemberRepo->findBy(['user' => $user]);
            $clubs = array_map(fn($cm) => $cm->getClub(), $clubMembers);
            $feedbacks = $repo->createQueryBuilder('f')
                ->innerJoin('f.evenement', 'e')
                ->where('e.club IN (:clubs)')
                ->setParameter('clubs', $clubs)
                ->getQuery()
                ->getResult();
        } else {
            $feedbacks = $repo->findBy(['user' => $user]);
        }

        return $this->render('feedback/index.html.twig', [
            'feedbacks' => $feedbacks,
            'clubGroups' => array_reduce($feedbacks, function ($carry, $f) {
                $club = $f->getEvenement()->getClub();
                $clubKey = $club->getId();
                $event = $f->getEvenement();
                $eventKey = $event->getId();

                if (!isset($carry[$clubKey])) {
                    $carry[$clubKey] = ['club' => $club, 'events' => []];
                }
                if (!isset($carry[$clubKey]['events'][$eventKey])) {
                    $carry[$clubKey]['events'][$eventKey] = ['event' => $event, 'feedbacks' => []];
                }
                $carry[$clubKey]['events'][$eventKey]['feedbacks'][] = $f;
                return $carry;
            }, []),
        ]);
    }

    #[Route('/new/{evenementId}', name: 'feedback_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, int $evenementId): Response
    {
        $evenement = $em->getRepository(\App\Entity\Evenement::class)->find($evenementId);
        $feedback = new Feedback();
        $feedback->setEvenement($evenement);
        $feedback->setUser($this->getUser());

        $form = $this->createForm(FeedbackType::class, $feedback);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($feedback);
            $em->flush();
            $this->addFlash('success', 'Feedback envoyé !');
            return $this->redirectToRoute('feedback_index');
        }

        return $this->render('feedback/new.html.twig', [
            'form' => $form->createView(),
            'evenement' => $evenement,
        ]);
    }

    #[Route('/{id}/delete', name: 'feedback_delete', methods: ['POST'])]
    public function delete(Request $request, Feedback $feedback, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        if (!$user || ($feedback->getUser() !== $user && !$this->isGranted('ROLE_ADMIN'))) {
            $this->addFlash('error', 'Accès refusé.');
            return $this->redirectToRoute('feedback_index');
        }

        if ($this->isCsrfTokenValid('delete'.$feedback->getId(), $request->request->get('_token'))) {
            $em->remove($feedback);
            $em->flush();
        }
        return $this->redirectToRoute('feedback_index');
    }
}