<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'reviews', uniqueConstraints: [new ORM\UniqueConstraint(name: 'uniq_review_author_target_ride', columns: ['ride_id', 'author_id', 'target_id'])])]
class Review
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Ride $ride;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $author;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $target;

    #[ORM\Column]
    #[Assert\Range(min: 1, max: 5)]
    private int $rating;

    #[ORM\Column(length: 1000)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 1000)]
    private string $comment;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct(Ride $ride, User $author, User $target, int $rating, string $comment)
    {
        $this->ride = $ride;
        $this->author = $author;
        $this->target = $target;
        $this->rating = $rating;
        $this->comment = trim($comment);
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getRide(): Ride { return $this->ride; }
    public function getAuthor(): User { return $this->author; }
    public function getTarget(): User { return $this->target; }
    public function getRating(): int { return $this->rating; }
    public function getComment(): string { return $this->comment; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
