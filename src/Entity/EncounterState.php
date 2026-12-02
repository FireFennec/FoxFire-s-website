<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\EncounterStateRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Represents the current initiative and round state of an encounter.
 */
#[ORM\Entity(repositoryClass: EncounterStateRepository::class)]
class EncounterState
{
    #[ORM\Id]
    #[ORM\Column]
    private int $id = 1;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?EncounterCombatant $activeCombatant = null;

    #[ORM\Column]
    private int $roundNumber = 1;

    public function getId(): int
    {
        return $this->id;
    }

    public function getActiveCombatant(): ?EncounterCombatant
    {
        return $this->activeCombatant;
    }

    public function setActiveCombatant(
        ?EncounterCombatant $activeCombatant
    ): static {
        $this->activeCombatant = $activeCombatant;

        return $this;
    }

    public function getRoundNumber(): int
    {
        return $this->roundNumber;
    }

    /**
     * Sets the current round number.
     */
    public function setRoundNumber(int $roundNumber): static
    {
        if ($roundNumber < 1) {
            throw new \InvalidArgumentException(
                'Round number must be at least 1.'
            );
        }

        $this->roundNumber = $roundNumber;

        return $this;
    }

    /**
     * Advances the encounter to the next round.
     */
    public function advanceRound(): void
    {
        ++$this->roundNumber;
    }

    /**
     * Resets the encounter to its initial state.
     */
    public function reset(): void
    {
        $this->activeCombatant = null;
        $this->roundNumber = 1;
    }
}
