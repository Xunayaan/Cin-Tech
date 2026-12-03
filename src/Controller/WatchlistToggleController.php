<?php

namespace App\Controller;

use App\Entity\Movie;
use App\Entity\User;
use App\Enum\WatchStatus;
use App\Repository\WatchlistItemRepository;
use App\Service\WatchlistCalculator;
use App\Service\WatchlistManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Point d'entrée AJAX : basculer l'état d'un film sans recharger la page.
 */
final class WatchlistToggleController extends AbstractController
{
    public const CSRF_TOKEN_ID = 'watchlist_toggle';

    #[Route('/ma-liste/film/{id}/basculer', name: 'app_watchlist_toggle', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function toggle(
        Movie $movie,
        Request $request,
        WatchlistManager $manager,
        WatchlistItemRepository $repository,
        WatchlistCalculator $calculator,
    ): JsonResponse {
        // 1. Jeton CSRF (envoyé dans l'en-tête X-CSRF-Token par le JavaScript).
        if (!$this->isCsrfTokenValid(self::CSRF_TOKEN_ID, (string) $request->headers->get('X-CSRF-Token'))) {
            return $this->json(['error' => 'Jeton CSRF invalide.'], 403);
        }

        // 2. Validation stricte de l'entrée : seules les valeurs de l'enum sont acceptées.
        $status = WatchStatus::tryFrom($request->getPayload()->getString('status'));
        if (null === $status) {
            return $this->json(['error' => 'État invalide.'], 422);
        }

        /** @var User $user */
        $user = $this->getUser();
        $item = $manager->toggle($user, $movie, $status);

        return $this->json([
            'movieId' => $movie->getId(),
            'status' => $item?->getStatus()?->value, // null => film retiré de la liste
            'summary' => $calculator->summary($repository->findForUser($user)),
        ]);
    }
}
