<?php
namespace App\Controller;

use App\Entity\Comment;
use App\Entity\Inventory;
use App\Form\CommentType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class CommentController extends AbstractController
{
    #[Route('/inventory/{id}/comment', name: 'inventory_comment')]
    public function addComment(
        Inventory $inventory,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $this->denyAccessUnlessGranted('INVENTORY_EDIT', $inventory);

        $comment = new Comment();
        $comment->setInventory($inventory);
        $comment->setAuthor($this->getUser());

        $form = $this->createForm(CommentType::class, $comment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($comment);
            $em->flush();

            $this->addFlash('success', 'Comment added!');
            return $this->redirectToRoute('app_inventory_show', ['id' => $inventory->getId()]);
        }

        return $this->render('comment/add.html.twig', [
            'form' => $form->createView(),
            'inventory' => $inventory,
        ]);
    }
}