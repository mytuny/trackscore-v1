<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20201225083421 extends AbstractMigration
{
    public function getDescription() : string
    {
        return '';
    }

    public function up(Schema $schema) : void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE leaderboard (id INT AUTO_INCREMENT NOT NULL, uuid_admin VARCHAR(255) NOT NULL, uuid_public VARCHAR(255) NOT NULL, title VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE player (id INT AUTO_INCREMENT NOT NULL, full_name VARCHAR(255) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE player_leaderboard (player_id INT NOT NULL, leaderboard_id INT NOT NULL, INDEX IDX_4019BBC699E6F5DF (player_id), INDEX IDX_4019BBC65CE067D8 (leaderboard_id), PRIMARY KEY(player_id, leaderboard_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE score (id INT AUTO_INCREMENT NOT NULL, leaderboard_id INT NOT NULL, player_id INT NOT NULL, score DOUBLE PRECISION DEFAULT NULL, INDEX IDX_329937515CE067D8 (leaderboard_id), INDEX IDX_3299375199E6F5DF (player_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE player_leaderboard ADD CONSTRAINT FK_4019BBC699E6F5DF FOREIGN KEY (player_id) REFERENCES player (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE player_leaderboard ADD CONSTRAINT FK_4019BBC65CE067D8 FOREIGN KEY (leaderboard_id) REFERENCES leaderboard (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE score ADD CONSTRAINT FK_329937515CE067D8 FOREIGN KEY (leaderboard_id) REFERENCES leaderboard (id)');
        $this->addSql('ALTER TABLE score ADD CONSTRAINT FK_3299375199E6F5DF FOREIGN KEY (player_id) REFERENCES player (id)');
    }

    public function down(Schema $schema) : void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE player_leaderboard DROP FOREIGN KEY FK_4019BBC65CE067D8');
        $this->addSql('ALTER TABLE score DROP FOREIGN KEY FK_329937515CE067D8');
        $this->addSql('ALTER TABLE player_leaderboard DROP FOREIGN KEY FK_4019BBC699E6F5DF');
        $this->addSql('ALTER TABLE score DROP FOREIGN KEY FK_3299375199E6F5DF');
        $this->addSql('DROP TABLE leaderboard');
        $this->addSql('DROP TABLE player');
        $this->addSql('DROP TABLE player_leaderboard');
        $this->addSql('DROP TABLE score');
    }
}
