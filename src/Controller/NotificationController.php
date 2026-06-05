<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Repository\NotificationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/notifications', name: 'notification_')]
class NotificationController extends AbstractController
{
    #[Route('/', name: 'index')]
    public function index(NotificationRepository $repo): Response
    {
        $notifications = $repo->findBy(['user' => $this->getUser()], ['createdAt' => 'DESC']);
        return $this->render('notification/index.html.twig', [
            'notifications' => $notifications,
        ]);
    }

    #[Route('/read/{id}', name: 'read', methods: ['POST'])]
    public function markRead(Notification $notification, EntityManagerInterface $em): Response
    {
        if ($notification->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }
        $notification->setIsRead(true);
        $em->flush();

        if ($notification->getLink()) {
            return $this->redirect($notification->getLink());
        }
        return $this->redirectToRoute('notification_index');
    }

    #[Route('/read-all', name: 'read_all', methods: ['POST'])]
    public function markAllRead(NotificationRepository $repo, EntityManagerInterface $em): Response
    {
        $repo->markAllReadForUser($this->getUser());
        $this->addFlash('success', 'Toutes les notifications ont été marquées comme lues.');
        return $this->redirectToRoute('notification_index');
    }

    #[Route('/_navbar', name: 'navbar')]
    public function navbar(NotificationRepository $repo): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return new Response('');
        }
        return $this->render('notification/_navbar.html.twig', [
            'unreadCount' => $repo->countUnreadByUser($user),
            'recentNotifications' => $repo->findUnreadByUser($user),
        ]);
    }
}
