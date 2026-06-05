<?php

namespace App\Repository;

use App\Entity\Participation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Participation>
 */
class ParticipationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Participation::class);
    }

    public function getMonthlyCounts(int $months = 12): array
    {
        $since = new \DateTime("-{$months} months");
        $items = $this->createQueryBuilder('p')
            ->select('p')
            ->where('p.registeredAt >= :since')
            ->setParameter('since', $since)
            ->getQuery()
            ->getResult();

        $data = [];
        foreach ($items as $p) {
            $key = $p->getRegisteredAt()->format('Y-m');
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
    //     * @return Participation[] Returns an array of Participation objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('p.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Participation
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
