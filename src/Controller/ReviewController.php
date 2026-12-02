<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use App\Entity\Review;
use App\Entity\Movie;
use App\Form\ReviewType;
use Symfony\Component\Security\Http\Attribute\IsGranted;


final class ReviewController extends AbstractController
{
    #[Route('/review/add/{id_movie}', name: 'app_review_form')]
    #[IsGranted('ROLE_USER')]

    public function addReview(Request $request, EntityManagerInterface $entityManager, int $id_movie): Response
    {
        $review = new Review();
        $movie = $entityManager->getRepository(Movie::class)->find($id_movie);
        $author = $this->getUser();
        if (!$movie) {
            throw $this->createNotFoundException('Film introuvable');
        }

        $form = $this->createForm(ReviewType::class, $review);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $review->setIdMovie($movie);
            $review->setAuthor($author);
            $entityManager->persist($review);
            $entityManager->flush();

            return $this->redirectToRoute('app_movie_show', ['id' => $id_movie]);
        }

        return $this->render('review/form.html.twig', [
            'form' => $form->createView(),
            'movie' => $movie,
        ]);
    }
}
