<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20220923111918 extends AbstractMigration
{
    public function getDescription() : string
    {
        return '';
    }

    public function up(Schema $schema) : void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE player_board (player_id INT NOT NULL, board_id INT NOT NULL, INDEX IDX_E724500199E6F5DF (player_id), INDEX IDX_E7245001E7EC5785 (board_id), PRIMARY KEY(player_id, board_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE player_board ADD CONSTRAINT FK_E724500199E6F5DF FOREIGN KEY (player_id) REFERENCES player (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE player_board ADD CONSTRAINT FK_E7245001E7EC5785 FOREIGN KEY (board_id) REFERENCES board (id) ON DELETE CASCADE');
        $this->addSql('DROP TABLE player_leaderboard');
        $this->addSql('ALTER TABLE score DROP FOREIGN KEY FK_329937515CE067D8');
        $this->addSql('DROP INDEX IDX_329937515CE067D8 ON score');
        $this->addSql('ALTER TABLE score CHANGE leaderboard_id board_id INT NOT NULL');
        $this->addSql('ALTER TABLE score ADD CONSTRAINT FK_32993751E7EC5785 FOREIGN KEY (board_id) REFERENCES board (id)');
        $this->addSql('CREATE INDEX IDX_32993751E7EC5785 ON score (board_id)');
    }

    public function down(Schema $schema) : void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE player_leaderboard (player_id INT NOT NULL, leaderboard_id INT NOT NULL, INDEX IDX_4019BBC699E6F5DF (player_id), INDEX IDX_4019BBC65CE067D8 (leaderboard_id), PRIMARY KEY(player_id, leaderboard_id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE player_leaderboard ADD CONSTRAINT FK_4019BBC65CE067D8 FOREIGN KEY (leaderboard_id) REFERENCES leaderboard (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE player_leaderboard ADD CONSTRAINT FK_4019BBC699E6F5DF FOREIGN KEY (player_id) REFERENCES player (id) ON DELETE CASCADE');
        $this->addSql('DROP TABLE player_board');
        $this->addSql('ALTER TABLE score DROP FOREIGN KEY FK_32993751E7EC5785');
        $this->addSql('DROP INDEX IDX_32993751E7EC5785 ON score');
        $this->addSql('ALTER TABLE score CHANGE board_id leaderboard_id INT NOT NULL');
        $this->addSql('ALTER TABLE score ADD CONSTRAINT FK_329937515CE067D8 FOREIGN KEY (leaderboard_id) REFERENCES leaderboard (id)');
        $this->addSql('CREATE INDEX IDX_329937515CE067D8 ON score (leaderboard_id)');
    }
}
