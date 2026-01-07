<?php

namespace App\DataFixtures;

use App\Entity\User;
use App\Entity\Inventory;
use App\Entity\InventoryField;
use App\Entity\Item;
use App\Entity\ItemFieldValue;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // Create a test user
        $user = new User();
        $user->setEmail('test@example.com');
        $user->setPassword(password_hash('password', PASSWORD_BCRYPT));
        $user->setName('Test User');
        $manager->persist($user);

        // Create an inventory
        $inventory = new Inventory();
        $inventory->setTitle('Demo Inventory');
        $inventory->setDescriptionMd('Demo inventory description in markdown');
        $inventory->setDescriptionHtml('<p>Demo inventory description in HTML</p>');
        $inventory->setCategory('General');
        $inventory->setTags(['demo', 'test']);
        $inventory->setImageUrl('https://via.placeholder.com/150');
        $inventory->setIsPublic(true);
        $inventory->setVersion(1);
        $inventory->setCreatedAt(new \DateTimeImmutable());
        $inventory->setUpdatedAt(new \DateTimeImmutable());
        $inventory->setOwner($user);
        $manager->persist($inventory); // <-- important

        // Add fields
        $field1 = new InventoryField();
        $field1->setTitle('Description');
        $field1->setType('text_multi');
        $field1->setDescription('Markdown description for Description field');
        $field1->setShowInTable(true);
        $field1->setPosition(1);
        $field1->setCreatedAt(new \DateTimeImmutable());
        $field1->setInventory($inventory);
        $manager->persist($field1);

        $field2 = new InventoryField();
        $field2->setTitle('Price');
        $field2->setType('number');
        $field2->setDescription('Markdown description for Price field');
        $field2->setShowInTable(true);
        $field2->setPosition(2);
        $field2->setCreatedAt(new \DateTimeImmutable());
        $field2->setInventory($inventory);
        $manager->persist($field2);

        $field3 = new InventoryField();
        $field3->setTitle('Link');
        $field3->setType('link');
        $field3->setDescription('Markdown description for Link field');
        $field3->setShowInTable(false);
        $field3->setPosition(3);
        $field3->setCreatedAt(new \DateTimeImmutable());
        $field3->setInventory($inventory);
        $manager->persist($field3);

        // Create an item
        $item = new Item();
        $item->setInventory($inventory);
        $item->setCustomId('ITEM-001');
        $item->setCreatedBy($user);
        $item->setCreatedAt(new \DateTimeImmutable());
        $manager->persist($item);

        // Add field values for the item
        $value1 = new ItemFieldValue();
        $value1->setItem($item);
        $value1->setField($field1);
        $value1->setValue('This is a demo item description.');
        $value1->setCreatedAt(new \DateTimeImmutable());
        $manager->persist($value1);

        $value2 = new ItemFieldValue();
        $value2->setItem($item);
        $value2->setField($field2);
        $value2->setValue('99');
        $value2->setCreatedAt(new \DateTimeImmutable());
        $manager->persist($value2);

        $value3 = new ItemFieldValue();
        $value3->setItem($item);
        $value3->setField($field3);
        $value3->setValue('https://example.com/item/001');
        $value3->setCreatedAt(new \DateTimeImmutable());
        $manager->persist($value3);

        $manager->flush();
    }
}