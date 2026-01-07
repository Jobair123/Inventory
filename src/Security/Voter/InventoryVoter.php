<?php
namespace App\Security\Voter;

use App\Entity\Inventory;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class InventoryVoter extends Voter
{
    public const VIEW   = 'INVENTORY_VIEW';
    public const EDIT   = 'INVENTORY_EDIT';
    public const DELETE = 'INVENTORY_DELETE';

    protected function supports(string $attribute, $subject): bool
    {
        return $subject instanceof Inventory 
            && in_array($attribute, [self::VIEW, self::EDIT, self::DELETE], true);
    }

protected function voteOnAttribute(string $attribute, $inventory, TokenInterface $token): bool
{
    $user = $token->getUser();

       // Admins can do everything
        if ($user instanceof User && in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return true;
        }


    switch ($attribute) {
        case self::VIEW:
            // Allow everyone if inventory is public
            if ($inventory->isPublic()) {
                return true;
            }

            // Only logged-in users can see private inventories
            if (!$user instanceof User) {
                return false;
            }

            return $inventory->getOwner() === $user
                || $inventory->getReaders()->contains($user)
                || $inventory->getWriters()->contains($user);

        case self::EDIT:
            if (!$user instanceof User) {
                return false;
            }
            return $inventory->getOwner() === $user
                || $inventory->getWriters()->contains($user);

        case self::DELETE:
            if (!$user instanceof User) {
                return false;
            }
            return $inventory->getOwner() === $user;
    }

    return false;
}

}