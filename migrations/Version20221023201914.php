<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20221023201914 extends AbstractMigration
{
    public function getDescription() : string
    {
        return '';
    }

    public function up(Schema $schema) : void
    {
        // this up() migration is auto-generated, please modify it to your needs
        // $this->addSql('CREATE TABLE board (id INT AUTO_INCREMENT NOT NULL, user_id INT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, uuid_admin VARCHAR(255) NOT NULL, uuid_public VARCHAR(255) NOT NULL, type ENUM(\'leaderboard\', \'scoreboard\'), title VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, public TINYINT(1) DEFAULT \'0\', score_format ENUM(\'0\', \'1\', \'2\'), score_sort ENUM(\'up\', \'down\'), score_unit VARCHAR(25) DEFAULT NULL, theme VARCHAR(255) DEFAULT NULL, commentable TINYINT(1) DEFAULT \'0\' NOT NULL, layout VARCHAR(255) DEFAULT NULL, INDEX IDX_58562B47A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('RENAME TABLE leaderboard TO board');
        $this->addSql('ALTER TABLE board ADD layout VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE board ADD type ENUM("leaderboard", "scoreboard") DEFAULT "leaderboard"');
        // $this->addSql('CREATE TABLE player_board (player_id INT NOT NULL, board_id INT NOT NULL, INDEX IDX_E724500199E6F5DF (player_id), INDEX IDX_E7245001E7EC5785 (board_id), PRIMARY KEY(player_id, board_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE round (id INT AUTO_INCREMENT NOT NULL, board_id INT DEFAULT NULL, name VARCHAR(255) DEFAULT NULL, INDEX IDX_C5EEEA34E7EC5785 (board_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE board ADD CONSTRAINT FK_58562B47A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        // $this->addSql('ALTER TABLE player_board ADD CONSTRAINT FK_E724500199E6F5DF FOREIGN KEY (player_id) REFERENCES player (id) ON DELETE CASCADE');
        // $this->addSql('ALTER TABLE player_board ADD CONSTRAINT FK_E7245001E7EC5785 FOREIGN KEY (board_id) REFERENCES board (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE round ADD CONSTRAINT FK_C5EEEA34E7EC5785 FOREIGN KEY (board_id) REFERENCES board (id) ON DELETE CASCADE');
        $this->addSql('RENAME TABLE player_leaderboard TO player_board');
        $this->addSql('ALTER TABLE player_board CHANGE leaderboard_id board_id INT NOT NULL');
        $this->addSql('ALTER TABLE score DROP FOREIGN KEY FK_329937515CE067D8');
        $this->addSql('ALTER TABLE score DROP FOREIGN KEY FK_3299375199E6F5DF');
        $this->addSql('DROP INDEX IDX_329937515CE067D8 ON score');
        $this->addSql('DELETE FROM score WHERE player_id IS NULL');
        $this->addSql('ALTER TABLE score ADD round_id INT DEFAULT NULL, CHANGE player_id player_id INT NOT NULL, CHANGE leaderboard_id board_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE score ADD CONSTRAINT FK_32993751E7EC5785 FOREIGN KEY (board_id) REFERENCES board (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE score ADD CONSTRAINT FK_32993751A6005CA0 FOREIGN KEY (round_id) REFERENCES round (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE score ADD CONSTRAINT FK_3299375199E6F5DF FOREIGN KEY (player_id) REFERENCES player (id) ON DELETE CASCADE');
        $this->addSql('CREATE INDEX IDX_32993751E7EC5785 ON score (board_id)');
        $this->addSql('CREATE INDEX IDX_32993751A6005CA0 ON score (round_id)');
    }

    public function down(Schema $schema) : void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('RENAME TABLE board TO leaderboard');
        $this->addSql('ALTER TABLE leaderboard DROP layout');
        $this->addSql('ALTER TABLE leaderboard DROP type');
        $this->addSql('ALTER TABLE round DROP FOREIGN KEY FK_C5EEEA34E7EC5785');
        $this->addSql('ALTER TABLE score DROP FOREIGN KEY FK_32993751E7EC5785');
        $this->addSql('ALTER TABLE score DROP FOREIGN KEY FK_32993751A6005CA0');
        $this->addSql('RENAME TABLE player_board TO player_leaderboard');
        $this->addSql('ALTER TABLE player_leaderboard CHANGE board_id leaderboard_id INT NOT NULL');
        $this->addSql('DROP TABLE round');
        $this->addSql('ALTER TABLE score DROP FOREIGN KEY FK_3299375199E6F5DF');
        $this->addSql('DROP INDEX IDX_32993751E7EC5785 ON score');
        $this->addSql('DROP INDEX IDX_32993751A6005CA0 ON score');
        $this->addSql('ALTER TABLE score DROP board_id, CHANGE player_id player_id INT DEFAULT NULL, CHANGE round_id leaderboard_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE score ADD CONSTRAINT FK_329937515CE067D8 FOREIGN KEY (leaderboard_id) REFERENCES leaderboard (id)');
        $this->addSql('ALTER TABLE score ADD CONSTRAINT FK_3299375199E6F5DF FOREIGN KEY (player_id) REFERENCES player (id)');
        $this->addSql('CREATE INDEX IDX_329937515CE067D8 ON score (leaderboard_id)');
        $this->addSql('ALTER TABLE user CHANGE created_at created_at DATETIME DEFAULT NULL');
    }
}
