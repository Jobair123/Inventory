<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
#[UniqueEntity(fields: ['email'], message: 'There is already an account with this email')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private ?string $email = null;

    #[ORM\ManyToMany(targetEntity: Inventory::class, mappedBy: 'writers')]
    private Collection $inventoriesWriteAccess;

     #[ORM\ManyToMany(targetEntity: Inventory::class, mappedBy: 'readers')]
    private Collection $inventoriesReadAccess;

    /** @var list<string> */
    #[ORM\Column(type: 'json')]
    private array $roles = [];

    #[ORM\Column(nullable: true)]
    private ?string $password = null; // nullable for social login

    #[ORM\Column(length: 128)]
    private ?string $name = null;

    #[ORM\Column(length: 20)]
    private string $status = 'active'; // "active" or "blocked"

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    // --- Extra profile fields ---
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $avatarUrl = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $oauthProvider = null; // "google", "facebook", etc.

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $oauthId = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $phone = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $address = null;

    /** @var Collection<int, Inventory> */
    #[ORM\OneToMany(targetEntity: Inventory::class, mappedBy: 'owner')]
    private Collection $inventories;

    public function __construct()
    {
        $this->inventories = new ArrayCollection();
        $this->inventoriesWriteAccess = new ArrayCollection();
        $this->inventoriesReadAccess = new ArrayCollection();

        $this->createdAt = new \DateTimeImmutable();
    }

    // --- Getters & Setters ---

    public function getId(): ?int { return $this->id; }

    public function getEmail(): ?string { return $this->email; }
    public function setEmail(string $email): static { $this->email = $email; return $this; }

    public function getUserIdentifier(): string { return (string) $this->email; }

    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';
        return array_unique($roles);
    }
    public function setRoles(array $roles): static { $this->roles = $roles; return $this; }

    public function getPassword(): ?string { return $this->password; }
    public function setPassword(?string $password): static { $this->password = $password; return $this; }

    public function getName(): ?string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function getAvatarUrl(): ?string { return $this->avatarUrl; }
    public function setAvatarUrl(?string $avatarUrl): static { $this->avatarUrl = $avatarUrl; return $this; }

    public function getOauthProvider(): ?string { return $this->oauthProvider; }
    public function setOauthProvider(?string $provider): static { $this->oauthProvider = $provider; return $this; }

    public function getOauthId(): ?string { return $this->oauthId; }
    public function setOauthId(?string $id): static { $this->oauthId = $id; return $this; }

    public function getPhone(): ?string { return $this->phone; }
    public function setPhone(?string $phone): static { $this->phone = $phone; return $this; }

    public function getAddress(): ?string { return $this->address; }
    public function setAddress(?string $address): static { $this->address = $address; return $this; }

    /** @return Collection<int, Inventory> */
    public function getInventories(): Collection { return $this->inventories; }

    public function addInventory(Inventory $inventory): static
    {
        if (!$this->inventories->contains($inventory)) {
            $this->inventories->add($inventory);
            $inventory->setOwner($this);
        }
        return $this;
    }

    public function removeInventory(Inventory $inventory): static
    {
        if ($this->inventories->removeElement($inventory)) {
            if ($inventory->getOwner() === $this) {
                $inventory->setOwner(null);
            }
        }
        return $this;
    }

    public function isAdmin(): bool
{
    return in_array('ROLE_ADMIN', $this->getRoles(), true);
}

public function grantAdmin(): static
{
    if (!$this->isAdmin()) {
        $this->roles[] = 'ROLE_ADMIN';
    }
    return $this;
}

public function revokeAdmin(): static
{
    $this->roles = array_filter($this->roles, fn($r) => $r !== 'ROLE_ADMIN');
    return $this;
}

    public function isActive(): bool
{
    return $this->status === 'active';
}

public function isBlocked(): bool
{
    return $this->status === 'blocked';
}

    #[\Deprecated]
    public function eraseCredentials(): void
    {
        // Deprecated, to be removed in Symfony 8
    }

    
}