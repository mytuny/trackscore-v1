<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20220906131150 extends AbstractMigration
{
    public function getDescription() : string
    {
        return '';
    }

    public function up(Schema $schema) : void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE `score` CHANGE `leaderboard_id` `leaderboard_id` INT(11) NULL DEFAULT NULL, CHANGE `player_id` `player_id` INT(11) NULL DEFAULT NULL');
    }

    public function down(Schema $schema) : void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE `score` CHANGE `leaderboard_id` `leaderboard_id` INT(11) NOT NULL, CHANGE `player_id` `player_id` INT(11) NOT NULL');
    }
}
