<?php

namespace App\Entity;

use App\Repository\ItemRepository;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Inventory;
use App\Entity\User;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;

#[ORM\Entity(repositoryClass: ItemRepository::class)]
#[ORM\UniqueConstraint(
    name: 'UNIQ_ITEM_CUSTOMID_PER_INVENTORY',
    fields: ['inventory', 'customId']
)]
#[ORM\HasLifecycleCallbacks] 
class Item
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Inventory::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Inventory $inventory = null;


    #[ORM\Column(length: 100)]
    private ?string $customId = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $createdBy = null;


    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

#[ORM\Column(type: 'integer')]
#[ORM\Version]  
private ?int $version = 1;

    #[ORM\OneToMany(mappedBy: 'item', targetEntity: ItemFieldValue::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $fieldValues;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null; //

 /**
     * @return Collection<int, ItemFieldValue>
     */
    public function getFieldValues(): Collection
    {
        return $this->fieldValues;
    }

    public function addFieldValue(ItemFieldValue $fieldValue): static
    {
        if (!$this->fieldValues->contains($fieldValue)) {
            $this->fieldValues->add($fieldValue);
            $fieldValue->setItem($this);
        }

        return $this;
    }

    public function removeFieldValue(ItemFieldValue $fieldValue): static
    {
        if ($this->fieldValues->removeElement($fieldValue)) {
            // set the owning side to null (unless already changed)
            if ($fieldValue->getItem() === $this) {
                $fieldValue->setItem(null);
            }
        }

        return $this;
    }


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCustomId(): ?string
    {
        return $this->customId;
    }

    public function setCustomId(string $customId): static
    {
        $this->customId = $customId;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getVersion(): ?int
    {
        return $this->version;
    }

    public function setVersion(int $version): static
    {
        $this->version = $version;

        return $this;
    }
    public function getInventory(): ?Inventory
    {
        return $this->inventory;
    }
    public function setInventory(?Inventory $inventory): static
    {
        $this->inventory = $inventory;

        return $this;
    }
    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }
    public function setCreatedBy(?User $createdBy): static
    {
        $this->createdBy = $createdBy;

        return $this;
    }

       public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->fieldValues = new ArrayCollection();


    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function getFieldValueByTitle(string $title): mixed
{
    foreach ($this->getFieldValues() as $value) {
        if ($value->getField()->getTitle() === $title) {
            return $value->getValue();
        }
    }
    return null;
}

#[ORM\PrePersist]
public function setCustomIdValue(): void
{
    if ($this->inventory && $this->inventory->getCustomIdFormat() && !$this->customId) {
        // Ideally inject CustomIdGenerator via service, but for simplicity:
        $generator = new \App\Service\CustomIdGenerator();
        $this->customId = $generator->generate(
            $this->inventory->getCustomIdFormat(),
            $this->inventory,
            $this
        );
    }
}


}
