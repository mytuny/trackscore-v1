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
     * @ORM\ManyToMany(targetEntity=Leaderboard::class, inversedBy="playersList")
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
     * @return Collection|Leaderboard[]
     */
    public function getBoard(): Collection
    {
        return $this->board;
    }

    public function addBoard(Leaderboard $board): self
    {
        if (!$this->board->contains($board)) {
            $this->board[] = $board;
        }

        return $this;
    }

    public function removeBoard(Leaderboard $board): self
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

    public function getScore(Leaderboard $board): Score
    {
        if ($this->board->contains($board)) {
            $filteredScore = $this->scores->filter(function (Score $score) {
                return $score->getPlayer()->getId() === $this->getId();
            });

            if (!$filteredScore->isEmpty()) {
                return $filteredScore->first();
            }

            return new Score();
        }
    }

    public function addScore(Score $score): self
    {
        if (!$this->scores->contains($score)) {
            $this->scores[] = $score;
            $score->setPlayer($this);
        }

        return $this;
    }

    public function removeScore(Score $score): self
    {
        if ($this->scores->removeElement($score)) {
            // set the owning side to null (unless already changed)
            if ($score->getPlayer() === $this) {
                $score->setPlayer(null);
                $score->setLeaderboard(null);
            }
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

    /**
     * Gets triggered only on delete player.
     *
     * @ORM\PreRemove
     */
    public function onPreRemove()
    {
        $scores = $this->getScores();
        if (empty($scores)) return;

        foreach($scores as $score) {
            $this->removeScore($score);
        }
    }
}
