<?php

namespace App\Entity;

use App\Repository\BoardRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * @ORM\Entity(repositoryClass=BoardRepository::class)
 * @ORM\HasLifecycleCallbacks
 */
class Board
{
    public const TYPE_LEADERBOARD = 'leaderboard';
    public const TYPE_SCOREBOARD = 'scoreboard';
    
    /**
     * @ORM\Column(type="datetime")
     */
    protected $createdAt;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     */
    protected $updatedAt;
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
     * @ORM\Column(type="string", columnDefinition="ENUM('leaderboard', 'scoreboard')", options={"default":"leaderboard"})
     */
    private $type;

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
     * @ORM\OrderBy({"fullName" = "ASC"})
     */
    private $players;

    /**
     * @ORM\OneToMany(targetEntity=Score::class, mappedBy="leaderboard")
     */
    private $scores;

    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":false})
     */
    private $public;

    /**
     * @ORM\Column(type="string", columnDefinition="ENUM('0', '1', '2')", options={"default":"0"})
     */
    private $score_format;

    /**
     * @ORM\Column(type="string", columnDefinition="ENUM('up', 'down')", options={"default":"down"})
     */
    private $score_sort;

    /**
     * @ORM\Column(type="string", length=25, nullable=true)
     */
    private $score_unit;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $theme;

    /**
     * @ORM\ManyToOne(targetEntity=User::class, inversedBy="leaderboards")
     */
    private $user;

    /**
     * @ORM\Column(type="boolean", options={"default":false})
     */
    private $commentable;

    /**
     * @ORM\OneToMany(targetEntity=Round::class, mappedBy="board")
     */
    private $rounds;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $layout;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     */
    private $premium;



    public function __construct(string $type = self::TYPE_LEADERBOARD)
    {
        $this->type = $type;
        $this->players = new ArrayCollection();
        $this->scores = new ArrayCollection();
        $this->rounds = new ArrayCollection();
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

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

        return $this;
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

    public function getCreatedAt(): ?\DateTime
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTime
    {
        return $this->updatedAt;
    }

    /**
     * Gets triggered only on insert.
     *
     * @ORM\PrePersist
     */
    public function onPrePersist()
    {
        $uuidAdmin = Uuid::fromString(Uuid::v4());
        $uuidPublic = Uuid::fromString(Uuid::v4());

        $this->uuidAdmin = $uuidAdmin->toBase58();
        $this->uuidPublic = $uuidPublic->toBase58();
        $this->createdAt = new \DateTime('now');
    }

    /**
     * Gets triggered every time on update.
     *
     * @ORM\PreUpdate
     */
    public function onPreUpdate()
    {
        $this->updatedAt = new \DateTime('now');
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

    /**
     * @return Collection|Score[]
     */
    public function getScores(): Collection
    {
        return $this->scores;
    }

    public function addScore(Score $score): self
    {
        if (!$this->scores->contains($score)) {
            $this->scores[] = $score;
            $score->setBoard($this);
        }

        return $this;
    }

    public function getPublic(): ?bool
    {
        return $this->public;
    }

    public function setPublic(?bool $public): self
    {
        $this->public = $public;

        return $this;
    }

    public function getScoreFormat(): ?string
    {
        return $this->score_format ?? '0';
    }

    public function setScoreFormat(string $score_format): self
    {
        $this->score_format = $score_format;

        return $this;
    }

    public function getScoreUnit(): ?string
    {
        return $this->score_unit;
    }

    public function setScoreUnit(?string $score_unit): self
    {
        $this->score_unit = $score_unit;

        return $this;
    }

    public function getScoreSort(): ?string
    {
        return $this->score_sort ?? 'up';
    }

    public function setScoreSort(string $score_sort): self
    {
        $this->score_sort = $score_sort;

        return $this;
    }

    public function getTheme(): ?string
    {
        return $this->theme ?? 'default';
    }

    public function setTheme(string $theme): self
    {
        $this->theme = $theme;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;

        return $this;
    }

    public function getCommentable(): ?bool
    {
        return $this->commentable;
    }

    public function setCommentable(bool $commentable): self
    {
        $this->commentable = $commentable;

        return $this;
    }

    /**
     * @return Collection|Round[]
     */
    public function getRounds(): Collection
    {
        return $this->rounds;
    }

    public function addRound(Round $round): self
    {
        if (!$this->rounds->contains($round)) {
            $this->rounds[] = $round;
            $round->setBoard($this);
        }

        return $this;
    }

    public function getLayout(): ?string
    {
        return $this->layout;
    }

    public function setLayout(?string $layout): self
    {
        $this->layout = $layout;

        return $this;
    }

    public function isPremium(): ?bool
    {
        return $this->premium;
    }

    public function setPremium(?bool $premium): self
    {
        $this->premium = $premium;

        return $this;
    }

    public function getSortedPlayers(): array
    {
        $board = $this;
        $players = $board->getPlayers()->toArray();

        if (Board::TYPE_LEADERBOARD === $board->getType()) {
            usort($players, function ($a, $b) use ($board) {
                $s1 = $a->getScore($board)->getScore();
                $s2 = $b->getScore($board)->getScore();
    
                if ('down' == $board->getScoreSort()) {
                    return ($s1 < $s2) ? -1 : 1;
                }
    
                return ($s1 > $s2) ? -1 : 1;
            });
        }

        if (Board::TYPE_SCOREBOARD === $board->getType()) {
            usort($players, function ($a, $b) use ($board) {
                $s1 = array_sum(array_map(function (Score $item) {
                    return $item->getScore();
                }, $a->getTotalScore($board)->toArray()));
                $s2 = array_sum(array_map(function (Score $item) {
                    return $item->getScore();
                }, $b->getTotalScore($board)->toArray()));

                if ('down' == $board->getScoreSort()) {
                    return ($s1 < $s2) ? -1 : 1;
                }

                return ($s1 > $s2) ? -1 : 1;
            });
        }

        return $players;
    }

    public function getSortedRounds()
    {
        $board = $this;
        $rounds = $board->getRounds()->toArray();
        $sortedRounds = [];

        foreach ($rounds as $round) {
            $sortedPlayers = $board->getSortedPlayers();
            $roundScores = $round->getScores();
            usort($sortedPlayers, function ($a, $b) use ($board, $roundScores) {
                $s1 = $roundScores->filter(function (Score $score) use ($a) {
                    return $score->getPlayer()->getId() === $a->getId();
                })->first();
                $s2 = $roundScores->filter(function (Score $score) use ($b) {
                    return $score->getPlayer()->getId() === $b->getId();
                })->first();

                $s1 = is_object($s1) ? $s1->getScore() : 0;
                $s2 = is_object($s2) ? $s2->getScore() : 0;

                if ('down' == $board->getScoreSort()) {
                    return ($s1 < $s2) ? -1 : 1;
                }

                return ($s1 > $s2) ? -1 : 1;
            });

            $sortedRounds[$round->getId()] = $sortedPlayers;
        }

        return $sortedRounds;
    }
}
