<?php

namespace App\Entity;

use App\Enum\WatchStatus;
use App\Repository\WatchlistItemRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Table d'association entre un membre (User) et un film (Movie).
 * Elle porte des données propres à la relation : l'état (à voir / déjà vu),
 * la date d'ajout et une note personnelle. Un film ne peut apparaître
 * qu'une seule fois dans la liste d'un même membre.
 */
#[ORM\Entity(repositoryClass: WatchlistItemRepository::class)]
#[ORM\Table(name: 'watchlist_item')]
#[ORM\UniqueConstraint(name: 'UNIQ_WATCHLIST_USER_MOVIE', columns: ['user_id', 'movie_id'])]
#[ORM\Index(name: 'IDX_WATCHLIST_USER_STATUS', columns: ['user_id', 'status'])]
#[UniqueEntity(fields: ['user', 'movie'], message: 'Ce film est déjà dans votre liste.', errorPath: 'movie')]
class WatchlistItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull(message: 'Veuillez choisir un film.')]
    private ?Movie $movie = null;

    #[ORM\Column(length: 20, enumType: WatchStatus::class)]
    #[Assert\NotNull(message: 'Veuillez choisir un état.')]
    private ?WatchStatus $status = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $addedAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 500, maxMessage: 'La note ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $note = null;

    public function __construct()
    {
        $now = new \DateTimeImmutable();
        $this->addedAt = $now;
        $this->updatedAt = $now;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getMovie(): ?Movie
    {
        return $this->movie;
    }

    public function setMovie(?Movie $movie): static
    {
        $this->movie = $movie;

        return $this;
    }

    public function getStatus(): ?WatchStatus
    {
        return $this->status;
    }

    public function setStatus(WatchStatus $status): static
    {
        if ($this->status !== $status) {
            $this->updatedAt = new \DateTimeImmutable();
        }
        $this->status = $status;

        return $this;
    }

    public function getAddedAt(): ?\DateTimeImmutable
    {
        return $this->addedAt;
    }

    public function setAddedAt(\DateTimeImmutable $addedAt): static
    {
        $this->addedAt = $addedAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(?string $note): static
    {
        $this->note = $note;
        $this->updatedAt = new \DateTimeImmutable();

        return $this;
    }
}
