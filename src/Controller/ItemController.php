<?php
// src/Controller/ItemController.php
namespace App\Controller;

use App\Entity\Inventory;
use App\Entity\Item;
use App\Entity\ItemFieldValue;
use App\Form\ItemFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Service\CustomIdGenerator;
use Symfony\Component\HttpFoundation\JsonResponse;
use App\Repository\ItemRepository;

class ItemController extends AbstractController
{
    // List items for an inventory
    #[Route('/inventory/{id}/items', name: 'item_index')]
    public function index(Inventory $inventory, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('INVENTORY_VIEW', $inventory);
        $items = $em->getRepository(Item::class)->findBy(['inventory' => $inventory]);

        return $this->render('item/index.html.twig', [
            'inventory' => $inventory,
            'items' => $items,
        ]);
    }

    // Create new item
    #[Route('/inventory/{id}/item/new', name: 'item_new')]
    public function new(Inventory $inventory, Request $request, EntityManagerInterface $em, CustomIdGenerator $idGenerator): Response
    {
        $this->denyAccessUnlessGranted('INVENTORY_EDIT', $inventory);

        $item = new Item();
        $item->setInventory($inventory);
        $item->setCreatedBy($this->getUser());
        $inventory->addItem($item);

        // Pre-generate ID for display
    if ($inventory->getCustomIdFormat()) {
        $item->setCustomId(
            $idGenerator->generate($inventory->getCustomIdFormat(), $inventory, $item)
        );
      
    }


        $form = $this->createForm(ItemFormType::class, $item, ['inventory' => $inventory]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($item);
            $em->flush(); // ensure ID available

            foreach ($inventory->getFields() as $field) {
                $key = 'field_'.$field->getId();
                $raw = $form->get($key)->getData();
               if ($raw !== null && $raw !== '') {
            $value = $this->normalizeValue($field->getType(), $raw);

            // For edit: update existing value if present
            $fv = $em->getRepository(ItemFieldValue::class)
                     ->findOneBy(['item' => $item, 'field' => $field]);

            if (!$fv) {
                $fv = new ItemFieldValue();
                $fv->setItem($item)->setField($field);
            }
            $fv->setValue($value);
            $em->persist($fv);
        }

            }
            $em->flush();

            $this->addFlash('success', 'Item created.');
            return $this->redirectToRoute('app_inventory_show', ['id' => $inventory->getId()]);
        }

        return $this->render('item/new.html.twig', [
            'inventory' => $inventory,
            'form' => $form->createView(),
        ]);
    }

    // Edit item
    #[Route('/item/{id}/edit', name: 'item_edit')]
    public function edit(Item $item, Request $request, EntityManagerInterface $em): Response
    {
        $inventory = $item->getInventory();
        $this->denyAccessUnlessGranted('INVENTORY_EDIT', $inventory);

        $form = $this->createForm(ItemFormType::class, $item, ['inventory' => $inventory]);

        // Pre-fill dynamic fields
        $existing = [];
        foreach ($item->getFieldValues() as $fv) {
            $existing[$fv->getField()->getId()] = $fv;
            $key = 'field_'.$fv->getField()->getId();
            if ($form->has($key)) {
                $form->get($key)->setData($this->denormalizeValue($fv->getField()->getType(), $fv->getValue()));
            }
        }

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            foreach ($inventory->getFields() as $field) {
                $key = 'field_'.$field->getId();
                if (!$form->has($key)) {
                    continue;
                }

                $raw = $form->get($key)->getData();
                $value = $this->normalizeValue($field->getType(), $raw);

                $fv = $existing[$field->getId()] ?? (new ItemFieldValue())->setItem($item)->setField($field);
                $fv->setValue($value);
                $em->persist($fv);
            }

            $em->flush();
            $this->addFlash('success', 'Item updated.');
            return $this->redirectToRoute('app_inventory_show', ['id' => $inventory->getId()]);
        }

        return $this->render('item/edit.html.twig', [
            'inventory' => $inventory,
            'form' => $form->createView(),
            'item' => $item,
        ]);
    }

    // Show item
    #[Route('/item/{id}', name: 'item_show')]
    public function show(Item $item): Response
    {
        $this->denyAccessUnlessGranted('INVENTORY_VIEW', $item->getInventory());

        return $this->render('item/show.html.twig', [
            'inventory' => $item->getInventory(),
            'item' => $item,
        ]);
    }

    // Delete item
    #[Route('/item/{id}/delete', name: 'item_delete', methods: ['POST'])]
    public function delete(Item $item, Request $request, EntityManagerInterface $em): Response
    {
        $inventory = $item->getInventory();
        $this->denyAccessUnlessGranted('INVENTORY_EDIT', $inventory);

        if ($this->isCsrfTokenValid('delete_item_'.$item->getId(), $request->request->get('_token'))) {
            $em->remove($item);
            $em->flush();
            $this->addFlash('success', 'Item deleted.');
        }

        return $this->redirectToRoute('item_index', ['id' => $inventory->getId()]);
    }

    private function normalizeValue(string $type, mixed $raw): ?string
    {
        if ($raw === null) return null;
        return match ($type) {
            'boolean' => $raw ? '1' : '0',
            'number'  => is_numeric($raw) ? (string) (int) $raw : null,
            'link'    => is_string($raw) ? trim($raw) : null,
            'text_single', 'text_multi' => is_string($raw) ? trim($raw) : null,
            default => is_string($raw) ? trim($raw) : null,
        };
    }

    private function denormalizeValue(string $type, ?string $stored): mixed
    {
        if ($stored === null) return null;
        return match ($type) {
            'boolean' => $stored === '1',
            'number'  => (int) $stored,
            default   => $stored,
        };
    }
#[Route('/inventory/{id}/items/bulk', name: 'item_bulk_action', methods: ['POST'])]
public function bulkAction(Inventory $inventory, Request $request, ItemRepository $repo, EntityManagerInterface $em): Response
{
    $ids = $request->request->all('ids');
    $action = $request->request->get('action');
    $token = $request->request->get('_token');

    if (!$this->isCsrfTokenValid('item_bulk', $token)) {
        $this->addFlash('error', 'Invalid CSRF token.');
        return $this->redirectToRoute('app_inventory_show', ['id' => $inventory->getId()]);
    }

    $items = $repo->findBy(['id' => $ids]);

    switch ($action) {
        case 'delete':
            foreach ($items as $item) {
                $this->denyAccessUnlessGranted('INVENTORY_EDIT', $inventory);
                $em->remove($item);
            }
            $em->flush();
            $this->addFlash('success', 'Selected items deleted.');
            break;

        case 'show':
            if (!empty($items)) {
                return $this->redirectToRoute('item_show', ['id' => $items[0]->getId()]);
            }
            break;

        case 'edit':
            if (!empty($items)) {
                return $this->redirectToRoute('item_edit', ['id' => $items[0]->getId()]);
            }
            break;
    }

    return $this->redirectToRoute('app_inventory_show', ['id' => $inventory->getId()]);
}

#[Route('/item/{id}/version', name: 'item_get_version', methods: ['GET'])]
public function getVersion(Item $item): JsonResponse
{
    return new JsonResponse([
        'version' => $item->getVersion(),
        'updated_at' => $item->getUpdatedAt()->format('Y-m-d H:i:s'),
    ]);
}

#[Route('/item/{id}/autosave', name: 'item_autosave', methods: ['POST'])]
public function autosave(Request $request, Item $item, EntityManagerInterface $em): JsonResponse
{

        $inventory = $item->getInventory();
    $this->denyAccessUnlessGranted('INVENTORY_EDIT', $inventory);

    $form = $this->createForm(ItemFormType::class, $item, [
        'inventory' => $inventory,
    ]);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        // Handle dynamic fields manually
        foreach ($inventory->getFields() as $field) {
            $formFieldName = 'field_'.$field->getId();
            if ($form->has($formFieldName)) {
                $value = $form->get($formFieldName)->getData();

                // Find existing ItemFieldValue
                $existing = null;
                foreach ($item->getFieldValues() as $fv) {
                    if ($fv->getField()->getId() === $field->getId()) {
                        $existing = $fv;
                        break;
                    }
                }

                if ($existing) {
                    $existing->setValue((string)$value);
                } else {
                    $fv = new ItemFieldValue();
                    $fv->setItem($item);
                    $fv->setField($field);
                    $fv->setValue((string)$value);
                    $item->addFieldValue($fv);
                    $em->persist($fv);
                }
            }
        }
        
        $item->setUpdatedAt(new \DateTimeImmutable());


        try {
            $em->flush();
            return new JsonResponse([
                'status' => 'ok',
                'version' => $item->getVersion(),
            ]);
        } catch (\Doctrine\ORM\OptimisticLockException $e) {
            return new JsonResponse([
                'status' => 'conflict',
                'message' => 'Another user updated this item.',
            ], 409);
        }
    }

    return new JsonResponse([
        'status' => 'error',
        'message' => 'Invalid data',
    ], 400);
}

}