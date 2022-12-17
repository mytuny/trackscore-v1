<?php

namespace App\Entity;

use App\Repository\PlayerRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=PlayerRepository::class)
 * @ORM\HasLifecycleCallbacks
 */
class Player
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     */
    private $fullName;

    /**
     * @ORM\ManyToMany(targetEntity=Board::class, inversedBy="playersList")
     */
    private $board;

    /**
     * @ORM\OneToMany(targetEntity=Score::class, mappedBy="player")
     */
    private $scores;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $image;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     */
    private $eliminated;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     */
    private $created_at;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     */
    private $updated_at;

    public function __construct()
    {
        $this->board = new ArrayCollection();
        $this->scores = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFullName(): ?string
    {
        return $this->fullName;
    }

    public function setFullName(string $fullName): self
    {
        $this->fullName = $fullName;

        return $this;
    }

    /**
     * @return Collection|Board[]
     */
    public function getBoard(): Collection
    {
        return $this->board;
    }

    public function addBoard(Board $board): self
    {
        if (!$this->board->contains($board)) {
            $this->board[] = $board;
        }

        return $this;
    }

    public function removeBoard(Board $board): self
    {
        $this->board->removeElement($board);

        return $this;
    }

    /**
     * @return Collection|Score[]
     */
    public function getScores(): Collection
    {
        return $this->scores;
    }

    public function getScore(Board $board): Score
    {
        if ($this->board->contains($board)) {
            $filteredScore = $this->getScores()->filter(function (Score $score) {
                return $score->getPlayer()->getId() === $this->getId();
            });

            if (!$filteredScore->isEmpty()) {
                return $filteredScore->first();
            }

            return new Score();
        }
    }

    /**
     * @return Collection|Score[]
     */
    public function getTotalScore(Board $board): Collection
    {
        if ($this->board->contains($board)) {
            $currentPlayer = $this;
            return $this->getScores()->filter(function (Score $score) use ($currentPlayer) {
                return $score->getPlayer()->getId() === $currentPlayer->getId();
            });
        }

        return new ArrayCollection();
    }

    public function addScore(Score $score): self
    {
        if (!$this->scores->contains($score)) {
            $this->scores[] = $score;
            $score->setPlayer($this);
        }

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): self
    {
        $this->image = $image;

        return $this;
    }

    public function getEliminated(): ?bool
    {
        return $this->eliminated;
    }

    public function setEliminated(?bool $eliminated): self
    {
        $this->eliminated = $eliminated;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->created_at;
    }

    public function setCreatedAt(?\DateTimeInterface $created_at): self
    {
        $this->created_at = $created_at;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updated_at;
    }

    public function setUpdatedAt(?\DateTimeInterface $updated_at): self
    {
        $this->updated_at = $updated_at;

        return $this;
    }
}
