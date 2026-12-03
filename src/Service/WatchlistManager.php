<?php

namespace App\Service;

use App\Entity\Movie;
use App\Entity\User;
use App\Entity\WatchlistItem;
use App\Enum\WatchStatus;
use App\Repository\WatchlistItemRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Règles de gestion de la liste personnelle d'un membre.
 */
final class WatchlistManager
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly WatchlistItemRepository $repository,
    ) {
    }

    /**
     * Bascule l'état d'un film pour un membre :
     *  - film absent de la liste            => ajouté avec l'état demandé ;
     *  - film présent avec un autre état    => l'état est remplacé ;
     *  - film présent avec le même état     => retiré de la liste.
     *
     * Retourne l'élément résultant, ou null si le film a été retiré.
     */
    public function toggle(User $user, Movie $movie, WatchStatus $status): ?WatchlistItem
    {
        $item = $this->repository->findOneByUserAndMovie($user, $movie);

        if (null === $item) {
            $item = (new WatchlistItem())
                ->setUser($user)
                ->setMovie($movie)
                ->setStatus($status);
            $this->em->persist($item);
            $this->em->flush();

            return $item;
        }

        if ($item->getStatus() === $status) {
            $this->em->remove($item);
            $this->em->flush();

            return null;
        }

        $item->setStatus($status);
        $this->em->flush();

        return $item;
    }
}
