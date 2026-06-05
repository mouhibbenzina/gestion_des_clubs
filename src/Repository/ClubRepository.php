<?php

namespace App\Repository;

use App\Entity\Club;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Club>
 */
class ClubRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Club::class);
    }

    public function findMostActive(int $limit = 10): array
    {
        return $this->createQueryBuilder('c')
            ->select('c.id, c.name, COUNT(e.id) as eventCount')
            ->join('c.evenements', 'e')
            ->groupBy('c.id')
            ->orderBy('eventCount', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function getMonthlyCounts(int $months = 12): array
    {
        $since = new \DateTime("-{$months} months");
        $clubs = $this->createQueryBuilder('c')
            ->select('c')
            ->where('c.createdAt >= :since')
            ->setParameter('since', $since)
            ->getQuery()
            ->getResult();

        $data = [];
        foreach ($clubs as $c) {
            $key = $c->getCreatedAt()->format('Y-m');
            $data[$key] = ($data[$key] ?? 0) + 1;
        }

        $series = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $d = new \DateTime("-{$i} months");
            $key = $d->format('Y-m');
            $series[] = ['label' => $d->format('M Y'), 'count' => $data[$key] ?? 0];
        }
        return $series;
    }

    //    /**
    //     * @return Club[] Returns an array of Club objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('c.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Club
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
