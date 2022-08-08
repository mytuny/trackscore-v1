<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20220722214314 extends AbstractMigration
{
    public function getDescription() : string
    {
        return '';
    }

    public function up(Schema $schema) : void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE leaderboard CHANGE score_format score_format ENUM(\'0\', \'1\', \'2\'), CHANGE score_sort score_sort ENUM(\'up\', \'down\')');
        $this->addSql('ALTER TABLE password_reset_token CHANGE user_id user_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE user ADD password_reset_token_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE user ADD CONSTRAINT FK_8D93D649AA2E96A0 FOREIGN KEY (password_reset_token_id) REFERENCES password_reset_token (id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_8D93D649AA2E96A0 ON user (password_reset_token_id)');
    }

    public function down(Schema $schema) : void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE leaderboard CHANGE score_format score_format VARCHAR(255) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, CHANGE score_sort score_sort VARCHAR(255) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE password_reset_token CHANGE user_id user_id INT NOT NULL');
        $this->addSql('ALTER TABLE user DROP FOREIGN KEY FK_8D93D649AA2E96A0');
        $this->addSql('DROP INDEX UNIQ_8D93D649AA2E96A0 ON user');
        $this->addSql('ALTER TABLE user DROP password_reset_token_id');
    }
}
