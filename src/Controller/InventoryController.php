<?php

namespace App\Controller;

use App\Entity\Inventory;
use App\Form\InventoryType;
use App\Repository\InventoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Form\InventoryAccessType;
use App\Entity\InventoryField;
use App\Repository\ItemRepository;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\JsonResponse;
use App\Entity\User;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use App\Entity\Comment;
use App\Form\CommentType;

#[Route('/inventory')]
final class InventoryController extends AbstractController
{
    #[Route(name: 'app_inventory_index', methods: ['GET'])]
    public function index(InventoryRepository $inventoryRepository): Response
    {


        $user = $this->getUser();
        $allInventories = $inventoryRepository->findAll();
        
        $inventories= [];
        foreach ($allInventories as $inventory) {
            if ($inventory->getOwner() === $user) {
            $inventories[] = [
                'entity' => $inventory,
                'access' => 'Owner',
            ];
        } elseif ($this->isGranted('INVENTORY_EDIT', $inventory)) {
            $inventories[] = [
                'entity' => $inventory,
                'access' => 'Editor',
            ];
        } elseif ($this->isGranted('INVENTORY_VIEW', $inventory)) {
            $inventories[] = [
                'entity' => $inventory,
                'access' => 'Reader',
            ];
        }


        }
 

        return $this->render('inventory/index.html.twig', [
            'inventories' => $inventories,
        ]);
    }

    #[Route('/inventory/bulk', name: 'inventory_bulk_action', methods: ['POST'])]
    public function bulkAction(Request $request, InventoryRepository $repo, EntityManagerInterface $em): Response
    {
    $ids = $request->request->all('ids'); // selected IDs
    $action = $request->request->get('action');

    $inventories = $repo->findBy(['id' => $ids]);

    switch ($action) {
        case 'delete':
            foreach ($inventories as $inv) {
                $this->denyAccessUnlessGranted('INVENTORY_DELETE', $inv);
                $em->remove($inv);
            }
            $em->flush();
            $this->addFlash('success', 'Selected inventories deleted.');
            break;

        case 'export':
            // implement CSV/Excel export logic here
            $this->addFlash('info', 'Export started.');
            break;

        case 'show':
            // redirect to first selected inventory
            if (!empty($inventories)) {
                return $this->redirectToRoute('app_inventory_show', ['id' => $inventories[0]->getId()]);
            }
            break;

        case 'edit':
            if (!empty($inventories)) {
                return $this->redirectToRoute('app_inventory_edit', ['id' => $inventories[0]->getId()]);
            }
            break;
    }

    return $this->redirectToRoute('app_inventory_index');
}

 #[Route('/new', name: 'app_inventory_new', methods: ['GET', 'POST'])]
public function new(Request $request, EntityManagerInterface $em, SessionInterface $session): Response
{
    $inventory = new Inventory();
    
    // Check if there's a draft in session
    $draftData = $session->get('inventory_draft', null);
    
    $form = $this->createForm(InventoryType::class, $inventory);
    
    // If draft exists and it's a GET request, pre-fill the form
    if ($request->isMethod('GET') && $draftData) {
        // Remove fields that should NOT be pre-filled from draft
        unset($draftData['owner'], $draftData['createdAt'], $draftData['updatedAt']);
        
        // Pre-fill form with draft data
        $form->submit($draftData, false); // false = don't clear missing fields
        
        // Add flash message to notify user
        $this->addFlash('info', 'Your draft has been restored. Click "Clear Draft" if you want to start fresh.');
    }
    
    $form->handleRequest($request);
    
    if ($form->isSubmitted() && $form->isValid()) {
        // Set required fields
        $inventory->setOwner($this->getUser());
        $inventory->setCreatedAt(new \DateTimeImmutable());
        $inventory->setUpdatedAt(new \DateTimeImmutable());
        
        // Set version to 1 for new inventory
        $inventory->setVersion(1);
        
        $em->persist($inventory);
        $em->flush();
        
        // Clear draft from session after successful save
        $session->remove('inventory_draft');
        
        $this->addFlash('success', 'Inventory created successfully.');
        return $this->redirectToRoute('app_inventory_show', ['id' => $inventory->getId()]);
    }
    
    return $this->render('inventory/new.html.twig', [
        'form' => $form->createView(),
        'has_draft' => !empty($draftData),
    ]);
}

#[Route('/{id}', name: 'app_inventory_show', methods: ['GET', 'POST'])]
public function show(Inventory $inventory, Request $request, ItemRepository $itemRepo, EntityManagerInterface $em): Response
{
    $this->denyAccessUnlessGranted('INVENTORY_VIEW', $inventory);

    // Table fields
    $fields = $inventory->getFields()->toArray();
    $fields = array_filter($fields, fn(InventoryField $f) => $f->isShowInTable());
    usort($fields, fn(InventoryField $a, InventoryField $b) => $a->getPosition() <=> $b->getPosition());

    // Pagination
    $page    = max(1, (int)$request->query->get('page', 1));
    $perPage = 10;

    $items = $itemRepo->getFilteredSortedItems($inventory, $request, $perPage, $page);
    $total = $itemRepo->countFilteredItems($inventory, $request);
    $pages = (int) ceil($total / $perPage);

    $sort      = $request->query->get('sort', 'createdAt');
    $direction = strtolower($request->query->get('direction', 'desc'));

   // Custom ID Format form
    $idForm = $this->createFormBuilder($inventory)
        ->add('customIdFormat', TextType::class, [
            'label' => 'Custom ID Format',
            'attr' => ['placeholder' => 'e.g. INV-{YYYY}-{SEQ}'],
            'help' => 'Available placeholders: {YYYY}, {MM}, {DD}, {SEQ}, {RND4}, {GUID}'
        ])
        ->getForm();
    $idForm->handleRequest($request);

    if ($idForm->isSubmitted() && $idForm->isValid()) {
        $em->flush();
        $this->addFlash('success', 'Custom ID format updated.');
        return $this->redirectToRoute('app_inventory_show', ['id' => $inventory->getId()]);
    }

    // Comment form
    $comment = new Comment();
    $comment->setInventory($inventory);
    $comment->setAuthor($this->getUser());

    $commentForm = $this->createForm(CommentType::class, $comment);
    $commentForm->handleRequest($request);

    if ($commentForm->isSubmitted() && $commentForm->isValid()) {
        $this->denyAccessUnlessGranted('INVENTORY_EDIT', $inventory);

        $em->persist($comment);
        $em->flush();

        $this->addFlash('success', 'Comment added!');
        return $this->redirectToRoute('app_inventory_show', ['id' => $inventory->getId()]);
    }

    return $this->render('inventory/show.html.twig', [
        'inventory'   => $inventory,
        'items'       => $items,
        'tableFields' => $fields,
        'sort'        => $sort,
        'direction'   => $direction,
        'page'        => $page,
        'pages'       => $pages,
        'idForm'      => $idForm->createView(),
        'commentForm' => $commentForm->createView(),
    ]);

}

   #[Route('/{id}/edit', name: 'app_inventory_edit', methods: ['GET', 'POST'])]
   public function edit(Request $request, Inventory $inventory, EntityManagerInterface $entityManager): Response
   {
    $this->denyAccessUnlessGranted('INVENTORY_EDIT', $inventory);

    $form = $this->createForm(InventoryType::class, $inventory);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        $entityManager->flush();
        return $this->redirectToRoute('app_inventory_index', [], Response::HTTP_SEE_OTHER);
    }

    return $this->render('inventory/edit.html.twig', [
        'inventory' => $inventory,
        'form' => $form,
    ]);
    }

   #[Route('/{id}', name: 'app_inventory_delete', methods: ['POST'])]
   public function delete(Request $request, Inventory $inventory, EntityManagerInterface $entityManager): Response
   {
    $this->denyAccessUnlessGranted('INVENTORY_DELETE', $inventory);

    if ($this->isCsrfTokenValid('delete'.$inventory->getId(), $request->getPayload()->getString('_token'))) {
        $entityManager->remove($inventory);
        $entityManager->flush();
    }

    return $this->redirectToRoute('app_inventory_index', [], Response::HTTP_SEE_OTHER);
   }


     #[Route('/inventory/{id}/access', name: 'inventory_access')]
    public function manageAccess(
        Inventory $inventory,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $this->denyAccessUnlessGranted('INVENTORY_EDIT', $inventory);

        $form = $this->createForm(InventoryAccessType::class, $inventory);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($inventory);
            $em->flush();

            $this->addFlash('success', 'Access list updated.');
            return $this->redirectToRoute('app_inventory_show', ['id' => $inventory->getId()]);
        }

        return $this->render('inventory/access.html.twig', [
            'inventory' => $inventory,
            'form' => $form->createView(),
        ]);
    }





#[Route('/{id}/export', name: 'app_inventory_export', methods: ['GET'])]
public function export(Inventory $inventory, Request $request, ItemRepository $itemRepo): StreamedResponse
{
    $this->denyAccessUnlessGranted('INVENTORY_VIEW', $inventory);

    // Get table fields (dynamic)
    $fields = $inventory->getFields()->toArray();
    $fields = array_filter($fields, fn(InventoryField $f) => $f->isShowInTable());
    usort($fields, fn($a, $b) => $a->getPosition() <=> $b->getPosition());

    // Get filtered + sorted items (all results)
    $items = $itemRepo->getFilteredSortedItems($inventory, $request, PHP_INT_MAX, 1);

    $response = new StreamedResponse(function () use ($items, $fields) {
        $output = fopen('php://output', 'w');

        // Add UTF-8 BOM for Excel compatibility
        fwrite($output, "\xEF\xBB\xBF");

        // Header row
        $header = ['ID', 'Custom ID', 'Created By', 'Created At'];
        foreach ($fields as $field) {
            $header[] = $field->getTitle();
        }
        fputcsv($output, $header);

        // Data rows
        foreach ($items as $item) {
            $row = [
                $item->getId(),
                $item->getCustomId(),
                $item->getCreatedBy()->getName(),
                $item->getCreatedAt()->format('Y-m-d H:i:s'),
            ];

            foreach ($fields as $field) {
                $value = null;
                foreach ($item->getFieldValues() as $fv) {
                    if ($fv->getField()->getId() === $field->getId()) {
                        $value = $fv->getValue();
                        break;
                    }
                }
                $row[] = (string) $value;
            }

            fputcsv($output, $row);
        }

        fclose($output);
    });

    $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
    $response->headers->set('Content-Disposition', 'attachment; filename="inventory.csv"');

    return $response;
}


#[Route('/inventory/{id}/reorder-fields', name: 'inventory_reorder_fields', methods: ['POST'])]
public function reorderFields(Request $request, Inventory $inventory, EntityManagerInterface $em): JsonResponse
{
    $data = json_decode($request->getContent(), true);

    foreach ($data as $fieldData) {
        $field = $em->getRepository(InventoryField::class)->find($fieldData['id']); // ✅ correct entity
        if ($field && $field->getInventory() === $inventory) {
            $field->setPosition($fieldData['position']);
            $em->persist($field); // ✅ ensure Doctrine tracks the update
        }
    }

    $em->flush();

    return new JsonResponse(['status' => 'ok']);
}



#[Route('/inventory/{id}/remove-writer/{userId}', name: 'inventory_remove_writer', methods: ['POST'])]
public function removeWriterAjax(
    Inventory $inventory,
    int $userId,
    EntityManagerInterface $em
): JsonResponse {
    $this->denyAccessUnlessGranted('INVENTORY_EDIT', $inventory);

    $user = $em->getRepository(User::class)->find($userId);
    if (!$user) {
        return new JsonResponse(['status' => 'error', 'message' => 'User not found'], 404);
    }

    if ($inventory->getWriters()->contains($user)) {
        $inventory->removeWriter($user);
        $em->flush();
        return new JsonResponse(['status' => 'ok']);
    }

    return new JsonResponse(['status' => 'error', 'message' => 'User not in writers'], 400);
}

#[Route('/inventory/{id}/remove-reader/{userId}', name: 'inventory_remove_reader', methods: ['POST'])]
public function removeReaderAjax(
    Inventory $inventory,
    int $userId,
    EntityManagerInterface $em
): JsonResponse {
    $this->denyAccessUnlessGranted('INVENTORY_EDIT', $inventory);

    $user = $em->getRepository(User::class)->find($userId);
    if (!$user) {
        return new JsonResponse(['status' => 'error', 'message' => 'User not found'], 404);
    }

    if ($inventory->getReaders()->contains($user)) {
        $inventory->removeReader($user);
        $em->flush();
        return new JsonResponse(['status' => 'ok']);
    }

    return new JsonResponse(['status' => 'error', 'message' => 'User not in readers'], 400);
}

#[Route('/inventory/{id}/version', name: 'inventory_get_version', methods: ['GET'])]
public function getVersion(Inventory $inventory): JsonResponse
{
    return new JsonResponse([
        'version' => $inventory->getVersion(),
        'updated_at' => $inventory->getUpdatedAt()->format('Y-m-d H:i:s'),
    ]);
}

#[Route('/inventory/{id}/autosave', name: 'inventory_autosave', methods: ['POST'])]
public function autosave(Request $request, Inventory $inventory, EntityManagerInterface $em): JsonResponse
{
    $this->denyAccessUnlessGranted('INVENTORY_EDIT', $inventory);
    
    $form = $this->createForm(InventoryType::class, $inventory);
    $form->handleRequest($request);
    
    if ($form->isSubmitted() && $form->isValid()) {
        try {
            $em->flush();
            return new JsonResponse([
                'status' => 'ok',
                'message' => 'Saved successfully',
                'version' => $inventory->getVersion(),
            ]);
        } catch (\Doctrine\ORM\OptimisticLockException $e) {
            return new JsonResponse([
                'status' => 'conflict',
                'message' => 'Another user updated this inventory.',
            ], 409);
        }
    }
    
    return new JsonResponse([
        'status' => 'error',
        'errors' => 'Invalid data',
    ], 400);
}


#[Route('/inventory/autosave/draft', name: 'inventory_autosave_draft', methods: ['POST'])]
public function autosaveDraft(Request $request, SessionInterface $session): JsonResponse
{
    try {
        $formData = $request->request->all()['inventory'] ?? [];
        
        if (empty($formData)) {
            return new JsonResponse([
                'status' => 'error',
                'message' => 'No data received',
            ], 400);
        }
        
        // Clean up the data - remove empty values for array fields
        foreach ($formData as $key => $value) {
            if (is_array($value) && empty($value)) {
                unset($formData[$key]);
            }
        }
        
        // Handle dynamic fields (custom fields collection)
        if (isset($formData['fields']) && is_array($formData['fields'])) {
            // Assign temporary IDs to new fields for tracking
            foreach ($formData['fields'] as &$field) {
                if (!isset($field['id']) && !isset($field['temp_id'])) {
                    $field['temp_id'] = 'temp_' . uniqid();
                }
            }
        }
        
        // Save to session
        $session->set('inventory_draft', $formData);
        
        return new JsonResponse([
            'status' => 'ok',
            'message' => 'Draft saved successfully',
            'saved_at' => (new \DateTime())->format('H:i:s'),
            'field_count' => isset($formData['fields']) ? count($formData['fields']) : 0,
        ]);
        
    } catch (\Exception $e) {
        return new JsonResponse([
            'status' => 'error',
            'message' => 'Failed to save draft: ' . $e->getMessage(),
        ], 500);
    }
}

#[Route('/inventory/clear-draft', name: 'inventory_clear_draft', methods: ['POST'])]
public function clearDraft(SessionInterface $session): JsonResponse
{
    $session->remove('inventory_draft');
    
    return new JsonResponse([
        'status' => 'ok',
        'message' => 'Draft cleared',
    ]);
}


#[Route('/inventory/{id}/toggle-public', name: 'inventory_toggle_public', methods: ['POST'])]
public function togglePublic(
    Inventory $inventory,
    EntityManagerInterface $em,
    Request $request
): JsonResponse {
    $this->denyAccessUnlessGranted('INVENTORY_DELETE', $inventory);
    

    $data = json_decode($request->getContent(), true);

    if (!isset($data['isPublic'])) {
        return new JsonResponse(['success' => false, 'error' => 'Missing isPublic field'], 400);
    }

    $inventory->setIsPublic((bool) $data['isPublic']);
    $inventory->setUpdatedAt(new \DateTimeImmutable());
    $em->flush();

    return new JsonResponse([
        'success' => true,
        'isPublic' => $inventory->isPublic(),
        'updatedAt' => $inventory->getUpdatedAt()->format('Y-m-d H:i:s')
    ]);
}
    

}
