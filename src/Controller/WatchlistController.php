<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\WatchlistItem;
use App\Enum\WatchStatus;
use App\Form\WatchlistItemType;
use App\Repository\WatchlistItemRepository;
use App\Service\WatchlistCalculator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Pages HTML de « Ma Liste » (CRUD complet).
 * Le basculement sans rechargement (AJAX) est dans WatchlistToggleController.
 */
#[IsGranted('ROLE_USER')]
final class WatchlistController extends AbstractController
{
    /** READ (liste) : onglet « À voir » / « Déjà vu », durée totale, tri par date d'ajout. */
    #[Route('/watchlist', name: 'app_watchlist_index', methods: ['GET'])]
    public function index(Request $request, WatchlistItemRepository $repository, WatchlistCalculator $calculator): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        // Paramètres de l'URL validés par liste blanche (jamais utilisés tels quels).
        $status = WatchStatus::tryFrom($request->query->getString('statut')) ?? WatchStatus::ToWatch;
        $direction = 'asc' === $request->query->getString('tri') ? 'asc' : 'desc';

        // Tri par date d'ajout fait en SQL ; le résumé (durées) porte sur les deux listes.
        $items = $repository->findForUser($user, $status, $direction);
        $allItems = $repository->findForUser($user);

        return $this->render('watchlist/index.html.twig', [
            'items' => $items,
            'status' => $status,
            'direction' => $direction,
            'summary' => $calculator->summary($allItems),
        ]);
    }

    /** CREATE : ajout d'un film depuis un formulaire. */
    #[Route('watchlist/add', name: 'app_watchlist_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $item = new WatchlistItem();
        $item->setUser($this->getUser());

        $form = $this->createForm(WatchlistItemType::class, $item);
        $form->handleRequest($request);
        $item->setUser($this->getUser());

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($item);
            $em->flush();
            $this->addFlash('success', 'Le film a été ajouté à votre liste.');

            return $this->redirectToRoute('app_watchlist_index', ['statut' => $item->getStatus()->value]);
        }

        return $this->render('watchlist/new.html.twig', ['form' => $form]);
    }

    /** READ (détail). */
    #[Route('watchlist/{id}', name: 'app_watchlist_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function show(WatchlistItem $item): Response
    {
        $this->denyUnlessItemBelongsToCurrentUser($item);

        return $this->render('watchlist/show.html.twig', ['item' => $item]);
    }

    /** UPDATE : changer l'état et la note. */
    #[Route('watchlist/{id}/modifier', name: 'app_watchlist_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function edit(WatchlistItem $item, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyUnlessItemBelongsToCurrentUser($item);

        $form = $this->createForm(WatchlistItemType::class, $item);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Votre liste a été mise à jour.');

            return $this->redirectToRoute('app_watchlist_index', ['statut' => $item->getStatus()->value]);
        }

        return $this->render('watchlist/edit.html.twig', ['item' => $item, 'form' => $form]);
    }

    /** DELETE : retrait d'un film (POST + jeton CSRF obligatoires). */
    #[Route('watchlist/{id}/supprimer', name: 'app_watchlist_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function delete(WatchlistItem $item, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyUnlessItemBelongsToCurrentUser($item);

        if ($this->isCsrfTokenValid('delete_watchlist'.$item->getId(), $request->getPayload()->getString('_token'))) {
            $status = $item->getStatus()->value;
            $em->remove($item);
            $em->flush();
            $this->addFlash('success', 'Le film a été retiré de votre liste.');

            return $this->redirectToRoute('app_watchlist_index', ['statut' => $status]);
        }

        $this->addFlash('warning', 'Jeton de sécurité invalide, la suppression a été annulée.');

        return $this->redirectToRoute('app_watchlist_index');
    }

    private function denyUnlessItemBelongsToCurrentUser(WatchlistItem $item): void
    {
        $currentUser = $this->getUser();

        if (!($currentUser instanceof User) || $item->getUser()?->getId() !== $currentUser->getId()) {
            throw $this->createAccessDeniedException('Cette entrée de liste ne vous appartient pas.');
        }
    }
}
