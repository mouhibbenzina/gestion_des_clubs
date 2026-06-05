<?php

namespace App\Service;

use App\Entity\Notification;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;

class NotificationService
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserRepository $userRepo,
    ) {}

    public function create(User $user, string $type, string $message, ?string $link = null): Notification
    {
        $notif = new Notification();
        $notif->setUser($user);
        $notif->setType($type);
        $notif->setMessage($message);
        $notif->setLink($link);
        $this->em->persist($notif);
        $this->em->flush();
        return $notif;
    }

    public function createForRole(string $role, string $type, string $message, ?string $link = null): void
    {
        $users = $this->userRepo->findByRole($role);
        foreach ($users as $user) {
            $this->create($user, $type, $message, $link);
        }
    }

    public function createForAdmins(string $type, string $message, ?string $link = null): void
    {
        $this->createForRole('ROLE_ADMIN', $type, $message, $link);
    }

    public function createForUser(int $userId, string $type, string $message, ?string $link = null): void
    {
        $user = $this->userRepo->find($userId);
        if ($user) {
            $this->create($user, $type, $message, $link);
        }
    }
}
