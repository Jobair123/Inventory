<?php
namespace App\Controller\Admin;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;

#[Route('/admin')]
class UserAdminController extends AbstractController
{
    #[Route('/users', name: 'admin_user_list', methods: ['GET'])]
    public function list(UserRepository $repo): Response
    {
        $users = $repo->findBy([], ['createdAt' => 'DESC']);

        return $this->render('admin/users.html.twig', [
            'users' => $users,
        ]);
    }

    

#[Route('/users/{id}/block', name: 'admin_user_block', methods: ['POST'])]
public function block(User $user, Request $request, EntityManagerInterface $em): Response
{
    $this->denyAccessUnlessGranted('ROLE_ADMIN');

    $this->isCsrfTokenValid('block_user_'.$user->getId(), $request->request->get('_token'))
        || throw $this->createAccessDeniedException();

    $wasBlocked = $user->isBlocked();
    $user->setStatus($wasBlocked ? 'active' : 'blocked');
    $em->flush();


    $this->addFlash('success', $user->isBlocked() ? 'User blocked.' : 'User unblocked.');
    return $this->redirectToRoute('admin_user_list');
}

#[Route('/users/{id}/toggle-admin', name: 'admin_user_toggle_admin', methods: ['POST'])]
public function toggleAdmin(User $user, Request $request, EntityManagerInterface $em): Response
{
    $this->denyAccessUnlessGranted('ROLE_ADMIN');

    $this->isCsrfTokenValid('toggle_admin_'.$user->getId(), $request->request->get('_token'))
        || throw $this->createAccessDeniedException();

    $user->isAdmin() ? $user->revokeAdmin() : $user->grantAdmin();
    $em->flush();

    $this->addFlash('success', $user->isAdmin() ? 'Admin granted.' : 'Admin revoked.');
    return $this->redirectToRoute('admin_user_list');
}

#[Route('/users/{id}/delete', name: 'admin_user_delete', methods: ['POST'])]
public function delete(User $user, Request $request, EntityManagerInterface $em): Response
{
    $this->denyAccessUnlessGranted('ROLE_ADMIN');

    $this->isCsrfTokenValid('delete_user_'.$user->getId(), $request->request->get('_token'))
        || throw $this->createAccessDeniedException();

    // Safety: prevent deleting yourself or last admin
    if ($this->getUser() && $this->getUser()->getId() === $user->getId()) {
        $this->addFlash('warning', 'You cannot delete your own account from admin.');
        return $this->redirectToRoute('admin_user_list');
    }

    if ($user->isAdmin() && $repo->countAdmins() <= 1) {
    $this->addFlash('warning', 'You cannot remove the last remaining admin.');
    return $this->redirectToRoute('admin_user_list');
}

    $em->remove($user);
    $em->flush();

    $this->addFlash('success', 'User deleted.');
    return $this->redirectToRoute('admin_user_list');
}

#[Route('/users/{id}/remove-self-admin', name: 'admin_user_remove_self_admin', methods: ['POST'])]
public function removeSelfAdmin(User $user, Request $request, EntityManagerInterface $em): Response
{
    $this->denyAccessUnlessGranted('ROLE_ADMIN');

    $this->isCsrfTokenValid('remove_self_admin_'.$user->getId(), $request->request->get('_token'))
        || throw $this->createAccessDeniedException();

    if ($this->getUser() && $this->getUser()->getId() === $user->getId()) {
        $user->revokeAdmin();
        $em->flush();
        $this->addFlash('info', 'You removed your own admin rights.');
        return $this->redirectToRoute('app_inventory_index'); // safe non-admin page
    }

    if ($user->isAdmin() && $repo->countAdmins() <= 1) {
    $this->addFlash('warning', 'You cannot remove the last remaining admin.');
    return $this->redirectToRoute('admin_user_list');
}

    $this->addFlash('warning', 'You can only remove your own admin rights.');
    return $this->redirectToRoute('admin_user_list');
}

// --- Bulk actions ---
    #[Route('/users/block-bulk', name: 'admin_user_block_bulk', methods: ['POST'])]
    public function blockBulk(Request $request, EntityManagerInterface $em, UserRepository $repo): Response
    {
        $ids = $request->request->all('selected_users');
        foreach ($repo->findBy(['id' => $ids]) as $user) {
            $user->setStatus('blocked');
        }
        $em->flush();
        $this->addFlash('success', 'Selected users have been blocked.');
        return $this->redirectToRoute('admin_user_list');
    }

    #[Route('/users/unblock-bulk', name: 'admin_user_unblock_bulk', methods: ['POST'])]
    public function unblockBulk(Request $request, EntityManagerInterface $em, UserRepository $repo): Response
    {
        $ids = $request->request->all('selected_users');
        foreach ($repo->findBy(['id' => $ids]) as $user) {
            $user->setStatus('active');
        }
        $em->flush();
        $this->addFlash('success', 'Selected users have been unblocked.');
        return $this->redirectToRoute('admin_user_list');
    }

    #[Route('/users/make-admin-bulk', name: 'admin_user_make_admin_bulk', methods: ['POST'])]
    public function makeAdminBulk(Request $request, EntityManagerInterface $em, UserRepository $repo): Response
    {
        $ids = $request->request->all('selected_users');
        foreach ($repo->findBy(['id' => $ids]) as $user) {
            $user->grantAdmin();
        }
        $em->flush();
        $this->addFlash('success', 'Selected users are now admins.');
        return $this->redirectToRoute('admin_user_list');
    }

    #[Route('/users/remove-admin-bulk', name: 'admin_user_remove_admin_bulk', methods: ['POST'])]
    public function removeAdminBulk(Request $request, EntityManagerInterface $em, UserRepository $repo): Response
    {
        $ids = $request->request->all('selected_users');
        foreach ($repo->findBy(['id' => $ids]) as $user) {
            if ($repo->countAdmins() <= 1 && $user->isAdmin()) {
                $this->addFlash('warning', 'Cannot remove the last remaining admin.');
                continue;
            }
            $user->revokeAdmin();
        }
        $em->flush();
        $this->addFlash('success', 'Admin rights removed from selected users.');
        return $this->redirectToRoute('admin_user_list');
    }

    #[Route('/users/delete-bulk', name: 'admin_user_delete_bulk', methods: ['POST'])]
    public function deleteBulk(Request $request, EntityManagerInterface $em, UserRepository $repo): Response
    {
        $ids = $request->request->all('selected_users');
        foreach ($repo->findBy(['id' => $ids]) as $user) {
            if ($this->getUser() && $this->getUser()->getId() === $user->getId()) {
                $this->addFlash('warning', 'You cannot delete your own account.');
                continue;
            }
            if ($user->isAdmin() && $repo->countAdmins() <= 1) {
                $this->addFlash('warning', 'Cannot delete the last remaining admin.');
                continue;
            }
            $em->remove($user);
        }
        $em->flush();
        $this->addFlash('success', 'Selected users have been deleted.');
        return $this->redirectToRoute('admin_user_list');
    }

}