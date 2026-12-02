<?php 

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use App\Entity\Movie;
use App\Controller\MovieController;
use App\Repository\MovieRepository;

class MovieControllerTest extends WebTestCase
{
    public function testShowMovie(): void
    {
        $client = static::createClient();
        $movie = static::getContainer()->get(MovieRepository::class)->findOneBy([]);
        $movieId = $movie->getId();

        $client->request('GET','/catalogue/'. $movieId);

        $this->assertResponseIsSuccessful();
    
    }

    // public function testShowMovieReturns404(): void
    // {
    //     $client = static::createClient();
    

    //     $client->request('GET','/catalogue/999999');

    //     $this->assertResponseIsSuccessful();
    
    // }

    public function testAddMovieReturns404(): void
    {
        $client = static::createClient();
        $client->request('GET','/catalogue');

        $this->assertResponseIsSuccessful();
    
    }
}