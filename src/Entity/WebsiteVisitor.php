<?php

namespace App\Entity;

use App\Repository\WebsiteVisitorRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: WebsiteVisitorRepository::class)]
class WebsiteVisitor
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 64, unique: true)]
    private ?string $visitorToken = null;

    #[ORM\Column]
    private \DateTimeImmutable $firstVisitAt;

    #[ORM\Column]
    private \DateTimeImmutable $lastVisitAt;

    public function __construct()
    {
        $now = new \DateTimeImmutable();

        $this->firstVisitAt = $now;
        $this->lastVisitAt = $now;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getVisitorToken(): ?string
    {
        return $this->visitorToken;
    }

    public function setVisitorToken(string $visitorToken): static
    {
        $this->visitorToken = $visitorToken;

        return $this;
    }

    public function getFirstVisitAt(): \DateTimeImmutable
    {
        return $this->firstVisitAt;
    }

    public function getLastVisitAt(): \DateTimeImmutable
    {
        return $this->lastVisitAt;
    }

    public function updateLastVisit(): static
    {
        $this->lastVisitAt = new \DateTimeImmutable();

        return $this;
    }
}
