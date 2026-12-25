<?php

declare(strict_types=1);

namespace App\Entity;

use App\Model\EncounterSideEnum;
use App\Repository\EncounterCombatantRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Represents a combatant participating in a D&D encounter.
 */
#[ORM\Entity(repositoryClass: EncounterCombatantRepository::class)]
#[ORM\HasLifecycleCallbacks]
class EncounterCombatant
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $name = null;

    #[ORM\Column(type: 'string', length: 10, enumType: EncounterSideEnum::class)]
    #[Assert\NotNull]
    private ?EncounterSideEnum $side = null;

    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\Positive]
    private ?int $maxHp = null;

    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\PositiveOrZero]
    private ?int $armorClass = null;

    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\PositiveOrZero]
    #[Assert\LessThanOrEqual(propertyPath: 'maxHp')]
    private ?int $currentHp = null;

    #[ORM\Column]
    #[Assert\NotNull]
    private ?int $initiative = null;

    #[ORM\ManyToOne(targetEntity: DndCharacter::class)]
    #[ORM\JoinColumn(nullable: true, unique: true, onDelete: 'SET NULL')]
    private ?DndCharacter $character = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getSide(): ?EncounterSideEnum
    {
        return $this->side;
    }

    public function setSide(?EncounterSideEnum $side): static
    {
        $this->side = $side;

        return $this;
    }

    public function getMaxHp(): ?int
    {
        return $this->maxHp;
    }

    public function setMaxHp(?int $maxHp): static
    {
        $this->maxHp = $maxHp;

        return $this;
    }

    public function getArmorClass(): ?int
    {
        return $this->armorClass;
    }

    public function setArmorClass(?int $armorClass): static
    {
        $this->armorClass = $armorClass;

        return $this;
    }

    public function getCurrentHp(): ?int
    {
        return $this->currentHp;
    }

    public function setCurrentHp(int $currentHp): static
    {
        $this->currentHp = $currentHp;

        return $this;
    }

    public function getInitiative(): ?int
    {
        return $this->initiative;
    }

    public function setInitiative(?int $initiative): static
    {
        $this->initiative = $initiative;

        return $this;
    }

    public function getCharacter(): ?DndCharacter
    {
        return $this->character;
    }

    public function setCharacter(?DndCharacter $character): static
    {
        $this->character = $character;

        return $this;
    }

    /**
     * Reduces current HP without going below zero.
     */
    public function takeDamage(int $amount): void
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Damage must be positive.');
        }

        $this->ensureHpInitialized();

        $this->setCurrentHp(
            max(0, $this->getCurrentHp() - $amount)
        );
    }

    /**
     * Restores HP without exceeding maximum HP.
     */
    public function heal(int $amount): void
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Healing must be positive.');
        }

        $this->ensureHpInitialized();

        $this->setCurrentHp(
            $this->getCurrentHp() + min(
                $amount,
                $this->getMaxHp() - $this->getCurrentHp()
            )
        );
    }

    /**
     * Initializes current HP if it has not been explicitly set.
     */
    #[ORM\PrePersist]
    public function initializeCurrentHp(): void
    {
        if ($this->currentHp === null) {
            $this->restoreFullHp();
        }
    }

    /**
     * Restores the combatant to full HP.
     */
    public function restoreFullHp(): void
    {
        $maxHp = $this->getMaxHp();

        if ($maxHp !== null && $maxHp > 0) {
            $this->setCurrentHp($maxHp);
        }
    }

    /**
     * Ensures that combatant HP has been initialized.
     */
    private function ensureHpInitialized(): void
    {
        if ($this->maxHp === null || $this->currentHp === null) {
            throw new \LogicException(
                'Combatant HP has not been initialized.'
            );
        }
    }
}
