<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20220923104858 extends AbstractMigration
{
    public function getDescription() : string
    {
        return '';
    }

    public function up(Schema $schema) : void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE board (id INT AUTO_INCREMENT NOT NULL, user_id INT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, uuid_admin VARCHAR(255) NOT NULL, uuid_public VARCHAR(255) NOT NULL, type ENUM(\'leaderboard\', \'scoreboard\'), title VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, public TINYINT(1) DEFAULT \'0\', score_format ENUM(\'0\', \'1\', \'2\'), score_sort ENUM(\'up\', \'down\'), score_unit VARCHAR(25) DEFAULT NULL, theme VARCHAR(255) DEFAULT NULL, commentable TINYINT(1) DEFAULT \'0\' NOT NULL, INDEX IDX_58562B47A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE board ADD CONSTRAINT FK_58562B47A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
    }

    public function down(Schema $schema) : void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE board');
    }
}
