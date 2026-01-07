<?php
namespace App\Service;

use App\Entity\Inventory;
use App\Entity\Item;
use Symfony\Component\Uid\Uuid;
use Doctrine\ORM\EntityManagerInterface;


class CustomIdGenerator
{
    public function __construct(private EntityManagerInterface $em) {}
    public function generate(string $format, Inventory $inventory, Item $item): string
    {
        
        $replacements = [
            '{YYYY}' => date('Y'),
            '{MM}'   => date('m'),
            '{DD}'   => date('d'),
            '{SEQ}'  => $inventory->getNextSequence(),
            '{RND4}' => str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT),
            '{GUID}' => Uuid::v4()->toRfc4122(),
        ];

        do {
            $customId = strtr($format, $replacements);
            $exists = $this->em->getRepository(Item::class)->findOneBy(['customId' => $customId]);
        } while ($exists);

        return $customId;

    }
}
