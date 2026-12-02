<?php

declare(strict_types=1);

namespace App\Service;

use Doctrine\ORM\QueryBuilder;
use Pagerfanta\Doctrine\ORM\QueryAdapter;
use Pagerfanta\Pagerfanta;

/**
 * Creates paginated results and keeps the requested
 * page within the available range.
 */
class PaginationService
{
    public function paginate(
        QueryBuilder $queryBuilder,
        int $page,
        int $maxPerPage
    ): Pagerfanta {
        $pager = new Pagerfanta(new QueryAdapter($queryBuilder));

        $pager->setMaxPerPage($maxPerPage);

        $page = max(1, $page);
        $page = min($page, max(1, $pager->getNbPages()));

        $pager->setCurrentPage($page);

        return $pager;
    }
}
