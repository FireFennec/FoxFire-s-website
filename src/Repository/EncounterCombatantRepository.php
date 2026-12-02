<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\EncounterCombatant;
use App\Model\EncounterSideEnum;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EncounterCombatant>
 */
class EncounterCombatantRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EncounterCombatant::class);
    }

    /**
     * Returns combatants of the specified side ordered by initiative.
     *
     * @return EncounterCombatant[]
     */
    public function findBySideOrderedByInitiative(
        EncounterSideEnum $side
    ): array {
        return $this->findBy(
            ['side' => $side],
            ['initiative' => 'DESC']
        );
    }

    /**
     * Returns all combatants ordered by initiative and ID.
     *
     * @return EncounterCombatant[]
     */
    public function findAllOrderedByInitiative(): array
    {
        return $this->findBy(
            [],
            ['initiative' => 'DESC', 'id' => 'ASC']
        );
    }
}
