<?php
namespace App\Controller;

use App\Entity\Item;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Entity\Inventory;
class SearchController extends AbstractController
{
 #[Route('/search', name: 'global_search')]
 public function search(Request $request, EntityManagerInterface $em): Response
 {
    $query = trim($request->query->get('q', ''));

    $items = [];
    $inventories = [];

    if ($query) {
        // --- Item search ---
        $qb = $em->createQueryBuilder();
        $qb->select('i')
            ->from(Item::class, 'i')
            ->join('i.inventory', 'inv')
            ->leftJoin('i.fieldValues', 'fv')
            ->leftJoin('fv.field', 'f')
            ->where(
                $qb->expr()->orX(
                    $qb->expr()->like('i.customId', ':q'),
                    $qb->expr()->like('i.id', ':q'),
                    $qb->expr()->like('fv.value', ':q'),
                    $qb->expr()->like('f.title', ':q')
                )
            )
            ->andWhere('inv.isPublic = true')
            ->setParameter('q', '%'.$query.'%');

        $items = $qb->getQuery()->getResult();

        // --- Inventory search ---
        $qb2 = $em->createQueryBuilder();
        $qb2->select('inv')
            ->from(Inventory::class, 'inv')
            ->where(
                $qb2->expr()->orX(
                    $qb2->expr()->like('inv.title', ':q'),
                    $qb2->expr()->like('inv.descriptionMd', ':q'),
                    $qb2->expr()->like('inv.category', ':q'),
                    $qb2->expr()->like('inv.tags', ':q')
                )
            )
            ->andWhere('inv.isPublic = true')
            ->setParameter('q', '%'.$query.'%');

        $inventories = $qb2->getQuery()->getResult();
    }

    return $this->render('search/results.html.twig', [
        'query' => $query,
        'items' => $items,
        'inventories' => $inventories,
    ]);
}
}