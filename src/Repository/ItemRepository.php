<?php

namespace App\Repository;

use App\Entity\Inventory;
use App\Entity\Item;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\HttpFoundation\Request;

class ItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Item::class);
    }

    /**
     * Get filtered, sorted, and paginated items.
     */
public function getFilteredSortedItems(Inventory $inventory, Request $request, int $limit = 10, int $page = 1): array
{
    $qb = $this->createQueryBuilder('i')
        ->andWhere('i.inventory = :inventory')
        ->setParameter('inventory', $inventory)
        ->leftJoin('i.createdBy', 'u')
        ->addSelect('u');

    // Global search
    $search = trim((string) $request->query->get('search', ''));
    if ($search !== '') {
        $qb->andWhere('i.customId LIKE :search OR u.name LIKE :search')
           ->setParameter('search', '%'.$search.'%');
    }

    // Dynamic field filters
    $fieldCounter = 0;
    foreach ($inventory->getFields() as $field) {
        if (!$field->isShowInTable()) continue;

        $paramName = strtolower($field->getTitle());
        $filterVal = $request->query->get($paramName);

        if ($filterVal !== null && $filterVal !== '') {
            $fieldCounter++;
            // Use a sanitized parameter name - only alphanumeric + underscores
            $alias = 'fv_' . $fieldCounter;
            $fieldParam = 'field_' . $fieldCounter;
            $valParam = 'val_' . $fieldCounter;
            
            $qb->leftJoin('i.fieldValues', $alias)
               ->andWhere($alias.'.field = :' . $fieldParam)
               ->andWhere($alias.'.value LIKE :' . $valParam)
               ->setParameter($fieldParam, $field);
               if ($field->getType() === 'boolean') {
            // Normalize yes/no to 1/0
            $normalized = null;
            $val = strtolower(trim($filterVal));
            if (in_array($val, ['yes', 'true', '1'])) {
                $normalized = 1;
            } elseif (in_array($val, ['no', 'false', '0'])) {
                $normalized = 0;
            }

            if ($normalized !== null) {
                $qb->andWhere($alias.'.value = :' . $valParam)
                   ->setParameter($valParam, $normalized);
            }
        } else {
            // Default string matching
            $qb->andWhere($alias.'.value LIKE :' . $valParam)
               ->setParameter($valParam, '%'.trim($filterVal).'%');
        }
    

               
        }
    }

    // Sorting
    $sort = $request->query->get('sort', 'createdAt');
    $direction = strtolower($request->query->get('direction', 'desc')) === 'asc' ? 'ASC' : 'DESC';
    $qb->orderBy('i.'.$sort, $direction);

    // Pagination
    $qb->setFirstResult(($page - 1) * $limit)
       ->setMaxResults($limit);

    return $qb->getQuery()->getResult();
}

public function countFilteredItems(Inventory $inventory, Request $request): int
{
    $qb = $this->createQueryBuilder('i')
        ->select('COUNT(DISTINCT i.id)')
        ->andWhere('i.inventory = :inventory')
        ->setParameter('inventory', $inventory)
        ->leftJoin('i.createdBy', 'u');

    $search = trim((string) $request->query->get('search', ''));
    if ($search !== '') {
        $qb->andWhere('i.customId LIKE :search OR u.name LIKE :search')
           ->setParameter('search', '%'.$search.'%');
    }

    $fieldCounter = 0;
    foreach ($inventory->getFields() as $field) {
        if (!$field->isShowInTable()) continue;

        $paramName = strtolower($field->getTitle());
        $filterVal = $request->query->get($paramName);

        if ($filterVal !== null && $filterVal !== '') {
            $fieldCounter++;
            // Use a sanitized parameter name - only alphanumeric + underscores
            $alias = 'fv_' . $fieldCounter;
            $fieldParam = 'field_' . $fieldCounter;
            $valParam = 'val_' . $fieldCounter;
            
            $qb->leftJoin('i.fieldValues', $alias)
               ->andWhere($alias.'.field = :' . $fieldParam)
               ->andWhere($alias.'.value LIKE :' . $valParam)
               ->setParameter($fieldParam, $field)
               ->setParameter($valParam, '%'.trim($filterVal).'%');
        }
    }

    return (int) $qb->getQuery()->getSingleScalarResult();
}

}