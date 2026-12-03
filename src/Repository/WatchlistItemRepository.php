<?php

namespace App\Repository;

use App\Entity\Movie;
use App\Entity\User;
use App\Entity\WatchlistItem;
use App\Enum\WatchStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WatchlistItem>
 */
class WatchlistItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WatchlistItem::class);
    }

    public function findOneByUserAndMovie(User $user, Movie $movie): ?WatchlistItem
    {
        return $this->findOneBy(['user' => $user, 'movie' => $movie]);
    }

    /**
     * Éléments de la liste d'un membre, triés par date d'ajout.
     *
     * @return list<WatchlistItem>
     */
    public function findForUser(User $user, ?WatchStatus $status = null, string $direction = 'DESC'): array
    {
        $direction = 'ASC' === strtoupper($direction) ? 'ASC' : 'DESC';

        $qb = $this->createQueryBuilder('w')
            ->innerJoin('w.movie', 'm')
            ->addSelect('m')
            ->innerJoin('m.category', 'c')
            ->addSelect('c')
            ->andWhere('w.user = :user')
            ->setParameter('user', $user)
            ->orderBy('w.addedAt', $direction)
            ->addOrderBy('w.id', $direction);

        if (null !== $status) {
            $qb->andWhere('w.status = :status')->setParameter('status', $status);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Table de correspondance « id du film => état » pour afficher les bons
     * boutons actifs dans le catalogue (une seule requête pour tous les films).
     *
     * @return array<int, string>
     */
    public function findStatusMapForUser(User $user): array
    {
        $map = [];
        foreach ($this->findBy(['user' => $user]) as $item) {
            $map[$item->getMovie()->getId()] = $item->getStatus()->value;
        }

        return $map;
    }
}
