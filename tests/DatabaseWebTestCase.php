<?php

namespace App\Tests;

use App\Entity\Category;
use App\Entity\Movie;
use App\Entity\User;
use App\Entity\WatchlistItem;
use App\Enum\WatchStatus;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Classe de base des tests fonctionnels : base de test vide (schéma recréé avant
 * chaque test) et petites méthodes pour créer des données.
 */
abstract class DatabaseWebTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $tool = new SchemaTool($this->em);
        $tool->dropSchema($metadata);
        $tool->createSchema($metadata);
    }

    protected function createUser(string $email): User
    {
        $user = (new User())->setEmail($email)->setPassword('not-used-in-tests');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    protected function createMovie(string $title, int $duree): Movie
    {
        $category = $this->em->getRepository(Category::class)->findOneBy([]);
        if (null === $category) {
            $category = (new Category())->setNom('Science-fiction');
            $this->em->persist($category);
        }

        $movie = (new Movie())
            ->setTitre($title)
            ->setSynopsis('Synopsis de test')
            ->setDuree($duree)
            ->setDateSortie(new \DateTime('2000-01-01'))
            ->setNote(4.0)
            ->setCategory($category);
        $this->em->persist($movie);
        $this->em->flush();

        return $movie;
    }

    protected function addToList(User $user, Movie $movie, WatchStatus $status, ?string $addedAt = null): WatchlistItem
    {
        $item = (new WatchlistItem())->setUser($user)->setMovie($movie)->setStatus($status);
        if (null !== $addedAt) {
            $item->setAddedAt(new \DateTimeImmutable($addedAt));
        }
        $this->em->persist($item);
        $this->em->flush();

        return $item;
    }

    /** Récupère le jeton CSRF « watchlist_toggle » tel que le fournit la page du film (comme le fait le navigateur). */
    protected function fetchToggleToken(Movie $movie): string
    {
        $crawler = $this->client->request('GET', '/catalogue/'.$movie->getId());
        self::assertResponseIsSuccessful();

        return $crawler->filter('[data-controller="watchlist"]')->first()->attr('data-watchlist-token-value');
    }
}
