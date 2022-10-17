<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20220929132927 extends AbstractMigration
{
    public function getDescription() : string
    {
        return '';
    }

    public function up(Schema $schema) : void
    {
        // this up() migration is auto-generated, please modify it to your needs
        // $this->addSql('ALTER TABLE board ADD layout VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE score DROP FOREIGN KEY FK_3299375199E6F5DF');
        $this->addSql('ALTER TABLE score ADD CONSTRAINT FK_3299375199E6F5DF FOREIGN KEY (player_id) REFERENCES player (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE score DROP FOREIGN KEY FK_32993751A6005CA0');
        $this->addSql('ALTER TABLE score ADD CONSTRAINT FK_32993751A6005CA0 FOREIGN KEY (round_id) REFERENCES round (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE score DROP FOREIGN KEY FK_32993751E7EC5785');
        $this->addSql('ALTER TABLE score ADD CONSTRAINT FK_32993751E7EC5785 FOREIGN KEY (board_id) REFERENCES board (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE round DROP FOREIGN KEY FK_C5EEEA34E7EC5785');
        $this->addSql('ALTER TABLE round ADD CONSTRAINT FK_C5EEEA34E7EC5785 FOREIGN KEY (board_id) REFERENCES board (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema) : void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE board DROP layout');
        $this->addSql('ALTER TABLE score DROP FOREIGN KEY FK_3299375199E6F5DF');
        $this->addSql('ALTER TABLE score ADD CONSTRAINT FK_3299375199E6F5DF FOREIGN KEY (player_id) REFERENCES player (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE score DROP FOREIGN KEY FK_32993751A6005CA0');
        $this->addSql('ALTER TABLE score ADD CONSTRAINT FK_32993751A6005CA0 FOREIGN KEY (round_id) REFERENCES round (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE score DROP FOREIGN KEY FK_32993751E7EC5785');
        $this->addSql('ALTER TABLE score ADD CONSTRAINT FK_32993751E7EC5785 FOREIGN KEY (board_id) REFERENCES board (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE round DROP FOREIGN KEY FK_C5EEEA34E7EC5785');
        $this->addSql('ALTER TABLE round ADD CONSTRAINT FK_C5EEEA34E7EC5785 FOREIGN KEY (board_id) REFERENCES board (id) ON DELETE RESTRICT');
    }
}
