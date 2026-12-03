<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

/**
 * Represents a registered user with authentication credentials,
 * assigned security roles and account information.
 */
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
#[UniqueEntity(
    fields: ['username'],
    message: 'This username is already taken.'
)]
#[UniqueEntity(
    fields: ['email'],
    message: 'This email address is already registered.'
)]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30, unique: true)]
    #[Assert\NotBlank(message: 'Username cannot be empty.')]
    #[Assert\Length(
        min: 5,
        max: 30,
        minMessage: 'Username must contain at least 5 characters.',
        maxMessage: 'Username cannot exceed 30 characters.'
    )]
    private ?string $username = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(message: 'Email cannot be empty.')]
    #[Assert\Email(message: 'Please enter a valid email address.')]
    #[Assert\Length(max: 180)]
    private ?string $email = null;

    /**
     * The hashed password.
     */
    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column]
    private bool $isVerified = false;

    /**
     * @var Collection<int, Role>
     */
    #[ORM\ManyToMany(targetEntity: Role::class, inversedBy: 'users')]
    private Collection $assignedRoles;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $termsAcceptedAt = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $termsAcceptedVersion = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $profilePicture = null;

    /**
     * @var Collection<int, DndCharacter>
     */
    #[ORM\OneToMany(
        targetEntity: DndCharacter::class,
        mappedBy: 'owner',
        orphanRemoval: true
    )]
    private Collection $dndCharacters;

    public function __construct()
    {
        $this->assignedRoles = new ArrayCollection();
        $this->dndCharacters = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(?string $username): static
    {
        $this->username = $username;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        if ($this->username === null || $this->username === '') {
            throw new \LogicException('User identifier cannot be empty.');
        }

        return $this->username;
    }

    /**
     * Returns the user's security roles.
     *
     * @return list<string>
     */
    public function getRoles(): array
    {
        $roles = [];

        foreach ($this->assignedRoles as $assignedRole) {
            $roleName = $assignedRole->getName();

            if ($roleName !== null) {
                $roles[] = $roleName;
            }
        }

        // Every authenticated user receives the basic role.
        $roles[] = 'ROLE_USER';

        return array_values(array_unique($roles));
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * Ensure the session doesn't contain actual password hashes
     * by CRC32C-hashing them, as supported since Symfony 7.3.
     */
    public function __serialize(): array
    {
        $data = (array) $this;

        if ($this->password !== null) {
            $data["\0" . self::class . "\0password"] = hash(
                'crc32c',
                $this->password
            );
        }

        return $data;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
        // @deprecated, to be removed when upgrading to Symfony 8
    }

    public function isVerified(): bool
    {
        return $this->isVerified;
    }

    public function setIsVerified(bool $isVerified): static
    {
        $this->isVerified = $isVerified;

        return $this;
    }

    /**
     * @return Collection<int, Role>
     */
    public function getAssignedRoles(): Collection
    {
        return $this->assignedRoles;
    }

    public function addAssignedRole(Role $assignedRole): static
    {
        if (!$this->assignedRoles->contains($assignedRole)) {
            $this->assignedRoles->add($assignedRole);
            $assignedRole->addUser($this);
        }

        return $this;
    }

    public function removeAssignedRole(Role $assignedRole): static
    {
        if ($this->assignedRoles->removeElement($assignedRole)) {
            $assignedRole->removeUser($this);
        }

        return $this;
    }

    public function getTermsAcceptedAt(): ?\DateTimeImmutable
    {
        return $this->termsAcceptedAt;
    }

    public function setTermsAcceptedAt(?\DateTimeImmutable $termsAcceptedAt): static
    {
        $this->termsAcceptedAt = $termsAcceptedAt;

        return $this;
    }

    public function getTermsAcceptedVersion(): ?string
    {
        return $this->termsAcceptedVersion;
    }

    public function setTermsAcceptedVersion(?string $termsAcceptedVersion): static
    {
        $this->termsAcceptedVersion = $termsAcceptedVersion;

        return $this;
    }

    public function getProfilePicture(): ?string
    {
        return $this->profilePicture;
    }

    public function setProfilePicture(?string $profilePicture): static
    {
        $this->profilePicture = $profilePicture;

        return $this;
    }

    /**
     * @return Collection<int, DndCharacter>
     */
    public function getDndCharacters(): Collection
    {
        return $this->dndCharacters;
    }

    public function addDndCharacter(DndCharacter $dndCharacter): static
    {
        if (!$this->dndCharacters->contains($dndCharacter)) {
            $this->dndCharacters->add($dndCharacter);
            $dndCharacter->setOwner($this);
        }

        return $this;
    }

    public function removeDndCharacter(DndCharacter $dndCharacter): static
    {
        if ($this->dndCharacters->removeElement($dndCharacter)) {
            if ($dndCharacter->getOwner() === $this) {
                $dndCharacter->setOwner(null);
            }
        }

        return $this;
    }
}
