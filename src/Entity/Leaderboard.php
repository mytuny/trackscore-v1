<?php

namespace App\Entity;

use App\Repository\LeaderboardRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * @ORM\Entity(repositoryClass=LeaderboardRepository::class)
 * @ORM\HasLifecycleCallbacks
 */
class Leaderboard
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string")
     */
    private $uuidAdmin;

    /**
     * @ORM\Column(type="string")
     */
    private $uuidPublic;

    /**
     * @ORM\Column(type="string", length=255)
     */
    private $title;

    /**
     * @ORM\Column(type="text", nullable=true)
     */
    private $description;

    /**
     * @ORM\ManyToMany(targetEntity=Player::class, mappedBy="board")
     */
    private $players;

    /**
     * @ORM\Column(type="datetime")
     */
    protected $createdAt;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     */
    protected $updatedAt;

    public function __construct()
    {
        $this->players = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUuidAdmin(): ?string
    {
        return $this->uuidAdmin;
    }

    public function getUuidPublic(): ?string
    {
        return $this->uuidPublic;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    /**
     * Gets triggered only on insert
     * @ORM\PrePersist
     */
    public function onPrePersist()
    {
        $uuidAdmin = Uuid::fromString(Uuid::v4());
        $uuidPublic = Uuid::fromString(Uuid::v4());

        $this->uuidAdmin = $uuidAdmin->toBase58();
        $this->uuidPublic = $uuidPublic->toBase58();
        $this->createdAt = new \DateTime("now");
    }

    /**
     * Gets triggered every time on update
     * @ORM\PreUpdate
     */
    public function onPreUpdate()
    {
        $this->updatedAt = new \DateTime("now");
    }

    /**
     * @return Collection|Player[]
     */
    public function getPlayers(): Collection
    {
        return $this->players;
    }

    public function addPlayers(Player $players): self
    {
        if (!$this->players->contains($players)) {
            $this->players[] = $players;
            $players->addBoard($this);
        }

        return $this;
    }

    public function removePlayers(Player $players): self
    {
        if ($this->players->removeElement($players)) {
            $players->removeBoard($this);
        }

        return $this;
    }
}
