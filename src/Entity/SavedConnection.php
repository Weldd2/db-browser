<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'saved_connections')]
class SavedConnection
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, unique: true)]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    private ?string $host = null;

    #[ORM\Column]
    private ?int $port = null;

    #[ORM\OneToMany(mappedBy: 'savedConnection', targetEntity: SavedUser::class, orphanRemoval: true)]
    private Collection $savedUsers;

    public function __construct()
    {
        $this->savedUsers = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getHost(): ?string
    {
        return $this->host;
    }

    public function setHost(string $host): static
    {
        $this->host = $host;

        return $this;
    }

    public function getPort(): ?int
    {
        return $this->port;
    }

    public function setPort(int $port): static
    {
        $this->port = $port;

        return $this;
    }

    /**
     * @return Collection<int, SavedUser>
     */
    public function getSavedUsers(): Collection
    {
        return $this->savedUsers;
    }

    public function addSavedUser(SavedUser $savedUser): static
    {
        if (!$this->savedUsers->contains($savedUser)) {
            $this->savedUsers->add($savedUser);
            $savedUser->setSavedConnection($this);
        }

        return $this;
    }

    public function removeSavedUser(SavedUser $savedUser): static
    {
        if ($this->savedUsers->removeElement($savedUser)) {
            // set the owning side to null (unless already changed)
            if ($savedUser->getSavedConnection() === $this) {
                $savedUser->setSavedConnection(null);
            }
        }

        return $this;
    }
}
