<?php

namespace App\Repository;

use App\Entity\Evenement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Evenement>
 */
class EvenementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Evenement::class);
    }

    public function countByStatus(string $status): int
    {
        return $this->count(['status' => $status]);
    }

    public function countUpcoming(): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->where('e.dateDebut > :now')
            ->setParameter('now', new \DateTime())
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countOngoing(): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->where('e.dateDebut <= :now')
            ->andWhere('e.dateFin >= :now')
            ->setParameter('now', new \DateTime())
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countPast(): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->where('e.dateFin < :now')
            ->setParameter('now', new \DateTime())
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countAll(): int
    {
        return $this->count([]);
    }

    public function findTopRated(int $limit = 10): array
    {
        return $this->createQueryBuilder('e')
            ->select('e.id, e.nomEvenement, AVG(f.rating) as avgRating, COUNT(f.id) as feedbackCount')
            ->join('e.feedbacks', 'f')
            ->where('f.rating IS NOT NULL')
            ->groupBy('e.id')
            ->orderBy('avgRating', 'DESC')
            ->addOrderBy('feedbackCount', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function getMonthlyCounts(int $months = 12): array
    {
        $since = new \DateTime("-{$months} months");
        $items = $this->createQueryBuilder('e')
            ->select('e')
            ->where('e.createdAt >= :since')
            ->setParameter('since', $since)
            ->getQuery()
            ->getResult();

        $data = [];
        foreach ($items as $e) {
            $key = $e->getCreatedAt()->format('Y-m');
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
    //     * @return Evenement[] Returns an array of Evenement objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('e')
    //            ->andWhere('e.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('e.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Evenement
    //    {
    //        return $this->createQueryBuilder('e')
    //            ->andWhere('e.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
