<?php

namespace App\Tests\Controller;

use App\Enum\WatchStatus;
use App\Tests\DatabaseWebTestCase;

/**
 * TESTS FONCTIONNELS : pages « Ma Liste » (accès, filtre, durée totale, tri, CRUD, isolation entre membres).
 */
final class WatchlistControllerTest extends DatabaseWebTestCase
{
    public function testAnonymousVisitorIsRedirectedToLogin(): void
    {
        $this->client->request('GET', '/watchlist');

        self::assertResponseRedirects();
        self::assertStringContainsString('/login', (string) $this->client->getResponse()->headers->get('Location'));
    }

    public function testListShowsOnlyOwnMoviesOfTheSelectedTabWithTotalDuration(): void
    {
        $alice = $this->createUser('alice@test.fr');
        $bob = $this->createUser('bob@test.fr');
        $a = $this->createMovie('Alpha', 120);
        $b = $this->createMovie('Bravo', 90);
        $c = $this->createMovie('Charlie', 100);
        $d = $this->createMovie('Delta', 70);
        $this->addToList($alice, $a, WatchStatus::ToWatch);
        $this->addToList($alice, $b, WatchStatus::ToWatch);
        $this->addToList($alice, $c, WatchStatus::Watched);
        $this->addToList($bob, $d, WatchStatus::ToWatch); // film d'un autre membre

        $this->client->loginUser($alice);

        // Onglet « À voir » (par défaut) : 120 + 90 = 210 min = 3 h 30 min
        $crawler = $this->client->request('GET', '/watchlist');
        self::assertResponseIsSuccessful();
        self::assertCount(2, $crawler->filter('[data-watchlist-row]'));
        self::assertSelectorTextContains('[data-watchlist-total="to_watch"]', '3 h 30 min');
        self::assertSelectorTextNotContains('body', 'Delta');
        self::assertSelectorTextNotContains('body', 'Charlie');

        // Onglet « Déjà vu » : 100 min = 1 h 40 min
        $crawler = $this->client->request('GET', '/watchlist?statut=watched');
        self::assertCount(1, $crawler->filter('[data-watchlist-row]'));
        self::assertSelectorTextContains('[data-watchlist-total="watched"]', '1 h 40 min');
        self::assertSelectorTextContains('body', 'Charlie');
    }

    public function testListCanBeSortedByAddedDate(): void
    {
        $user = $this->createUser('alice@test.fr');
        $this->addToList($user, $this->createMovie('Ancien', 100), WatchStatus::ToWatch, '2026-01-01 10:00:00');
        $this->addToList($user, $this->createMovie('Recent', 100), WatchStatus::ToWatch, '2026-06-01 10:00:00');
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/watchlist?tri=desc');
        self::assertSame(['Recent', 'Ancien'], $crawler->filter('[data-watchlist-row] td:first-child a')->extract(['_text']));

        $crawler = $this->client->request('GET', '/watchlist?tri=asc');
        self::assertSame(['Ancien', 'Recent'], $crawler->filter('[data-watchlist-row] td:first-child a')->extract(['_text']));
        self::assertSelectorTextContains('body', '01/01/2026');
    }

    public function testCrudCreateUpdateAndDelete(): void
    {
        $user = $this->createUser('alice@test.fr');
        $movie = $this->createMovie('Alpha', 120);
        $this->client->loginUser($user);

        // CREATE
        $this->client->request('GET', '/watchlist/add');
        $this->client->submitForm('Enregistrer', [
            'watchlist_item[movie]' => (string) $movie->getId(),
            'watchlist_item[status]' => 'to_watch',
            'watchlist_item[note]' => 'À voir ce week-end',
        ]);
        self::assertResponseRedirects();
        $item = $this->em->getRepository(\App\Entity\WatchlistItem::class)->findOneBy(['user' => $user]);
        self::assertNotNull($item);
        self::assertSame(WatchStatus::ToWatch, $item->getStatus());

        // READ
        $this->client->request('GET', '/watchlist/'.$item->getId());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'À voir ce week-end');

        // UPDATE
        $this->client->request('GET', '/watchlist/'.$item->getId().'/modifier');
        $this->client->submitForm('Enregistrer', ['watchlist_item[status]' => 'watched']);
        self::assertResponseRedirects();
        $this->em->clear();
        $item = $this->em->getRepository(\App\Entity\WatchlistItem::class)->findOneBy(['user' => $user]);
        self::assertSame(WatchStatus::Watched, $item->getStatus());

        // DELETE (formulaire POST avec jeton CSRF, comme dans la page « Ma Liste »)
        $crawler = $this->client->request('GET', '/watchlist?statut=watched');
        $this->client->submit($crawler->filter('form[action$="/supprimer"]')->form());
        self::assertResponseRedirects();
        self::assertCount(0, $this->em->getRepository(\App\Entity\WatchlistItem::class)->findAll());
    }

    public function testAMemberCannotReadEditOrDeleteSomeoneElsesItem(): void
    {
        $owner = $this->createUser('owner@test.fr');
        $intruder = $this->createUser('intruder@test.fr');
        $item = $this->addToList($owner, $this->createMovie('Secret', 100), WatchStatus::ToWatch);
        $id = $item->getId();

        $this->client->loginUser($intruder);

        $this->client->request('GET', '/watchlist/'.$id);
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/watchlist/'.$id.'/modifier');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', '/watchlist/'.$id.'/supprimer', ['_token' => 'peu-importe']);
        self::assertResponseStatusCodeSame(403);

        $this->em->clear();
        self::assertNotNull($this->em->getRepository(\App\Entity\WatchlistItem::class)->find($id));
    }
}
