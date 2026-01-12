<?php

namespace App\Entity;

use App\Repository\InventoryRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use App\Entity\User;
use App\Entity\InventoryField;
use Symfony\Component\Validator\Constraints as Assert;
use App\Validator as AppAssert;


#[ORM\Entity(repositoryClass: InventoryRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[AppAssert\MaxThreeFieldsPerType] 
class Inventory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    private ?string $title = null;

    #[ORM\ManyToMany(targetEntity: User::class, inversedBy: 'inventoriesWriteAccess')]
    #[ORM\JoinTable(name: 'inventory_writers')] // <-- Added a unique table name
    private Collection $writers;

    #[ORM\ManyToMany(targetEntity: User::class, inversedBy: 'inventoriesReadAccess')]
    #[ORM\JoinTable(name: 'inventory_readers')] // <-- Added a unique table name
    private Collection $readers;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $descriptionMd = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $descriptionHtml = null;

    #[ORM\Column(length: 128)]
    private ?string $category = null;

    #[ORM\Column(type: Types::JSON)]
    private array $tags = [];

   

    #[ORM\Column]
    private ?bool $isPublic = false;
 
#[ORM\Column(type: 'integer')]
#[ORM\Version]   // 👈 tells Doctrine this is the version field
private ?int $version = 1;


    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\ManyToOne(inversedBy: 'inventories')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $owner = null;

    #[ORM\OneToMany(mappedBy: 'inventory', targetEntity: InventoryField::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $fields;

    #[ORM\OneToMany(mappedBy: 'inventory', targetEntity: Item::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $items;

    
   #[ORM\OneToMany(mappedBy: 'inventory', targetEntity: Comment::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
   private Collection $comments;





/** @return Collection<int, InventoryField> */
    public function getFields(): Collection
    {
        return $this->fields;
    }

    public function addField(InventoryField $field): self
    {
        if (!$this->fields->contains($field)) {
            $this->fields->add($field);
            $field->setInventory($this);
        }
        return $this;
    }

    public function removeField(InventoryField $field): self
    {
        if ($this->fields->removeElement($field)) {
            if ($field->getInventory() === $this) {
                $field->setInventory(null);
            }
        }
        return $this;
    }



    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): static
    {
        $this->id = $id;

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getDescriptionMd(): ?string
    {
        return $this->descriptionMd;
    }

    public function setDescriptionMd(string $descriptionMd): static
    {
        $this->descriptionMd = $descriptionMd;

        return $this;
    }

    public function getDescriptionHtml(): ?string
    {
        return $this->descriptionHtml;
    }

    public function setDescriptionHtml(?string $descriptionHtml): static
    {
        $this->descriptionHtml = $descriptionHtml;

        return $this;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    public function setCategory(string $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getTags(): array
    {
        return $this->tags;
    }

    public function setTags(array $tags): static
    {
        $this->tags = $tags;

        return $this;
    }


    public function isPublic(): ?bool
    {
        return $this->isPublic;
    }

    public function setIsPublic(bool $isPublic): static
    {
        $this->isPublic = $isPublic;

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

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

     #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }



    public function getOwner(): ?User
    {
        return $this->owner;
    }

    public function setOwner(?User $owner): static
    {
        $this->owner = $owner;

        return $this;
    }
    public function __construct()
{
    $this->writers = new ArrayCollection();
    $this->readers = new ArrayCollection();
    $this->fields = new ArrayCollection();
    $this->items = new ArrayCollection(); //
    $this->comments = new ArrayCollection();

}

// Writers
/** @return Collection<int, User> */
public function getWriters(): Collection
{
    return $this->writers;
}

public function addWriter(User $user): static
{
    if (!$this->writers->contains($user)) {
        $this->writers->add($user);
    }
    return $this;
}

public function removeWriter(User $user): static
{
    $this->writers->removeElement($user);
    return $this;
}

// Readers
/** @return Collection<int, User> */
public function getReaders(): Collection
{
    return $this->readers;
}

public function addReader(User $user): static
{
    if (!$this->readers->contains($user)) {
        $this->readers->add($user);
    }
    return $this;
}

public function removeReader(User $user): static
{
    $this->readers->removeElement($user);
    return $this;
}

/** @return Collection<int, Item> */
public function getItems(): Collection
{
    return $this->items;
}

public function addItem(Item $item): static
{
    if (!$this->items->contains($item)) {
        $this->items->add($item);
        $item->setInventory($this);
    }
    return $this;
}

public function removeItem(Item $item): static
{
    if ($this->items->removeElement($item)) {
        if ($item->getInventory() === $this) {
            $item->setInventory(null);
        }
    }
    return $this;
}

#[Assert\NotBlank(message: "Custom ID format cannot be empty.")]
#[Assert\Regex(
    pattern: '/^(?:[A-Za-z0-9\-\_]*({YYYY}|{MM}|{DD}|{SEQ}|{RND4}|{GUID})[A-Za-z0-9\-\_]*)+$/',
    message: "Invalid format. Allowed placeholders: {YYYY}, {MM}, {DD}, {SEQ}, {RND4}, {GUID}."
)]
#[ORM\Column(length: 255)]
private ?string $customIdFormat = null;

#[ORM\Column(type: 'integer')]
private int $sequenceCounter = 0;

public function getCustomIdFormat(): ?string
{
    return $this->customIdFormat;
}

public function setCustomIdFormat(?string $format): static
{
    $this->customIdFormat = $format;
    return $this;
}

public function getNextSequence(): int
{
    return ++$this->sequenceCounter;
}

/** @return Collection<int, Comment> */
public function getComments(): Collection
{
    return $this->comments;
}

public function addComment(Comment $comment): static
{
    if (!$this->comments->contains($comment)) {
        $this->comments->add($comment);
        $comment->setInventory($this);
    }
    return $this;
}

public function removeComment(Comment $comment): static
{
    if ($this->comments->removeElement($comment)) {
        if ($comment->getInventory() === $this) {
            $comment->setInventory(null);
        }
    }
    return $this;
}





}
