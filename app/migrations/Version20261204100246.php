<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261204100246 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE manifestation_interet (id INT AUTO_INCREMENT NOT NULL, mission_id INT NOT NULL, tih_id INT NOT NULL, message LONGTEXT NOT NULL, professional_name VARCHAR(160) NOT NULL, professional_email VARCHAR(180) NOT NULL, professional_phone VARCHAR(30) DEFAULT NULL, transmission_agreed TINYINT(1) NOT NULL, consent_version VARCHAR(50) NOT NULL, consent_given_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', submitted_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', withdrawn_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX UNIQ_MI_MISSION_TIH (mission_id, tih_id), INDEX IDX_809BCD36BE6CAE90 (mission_id), INDEX IDX_809BCD36D2C13886 (tih_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE manifestation_interet_event (id INT AUTO_INCREMENT NOT NULL, interet_id INT NOT NULL, actor_id INT DEFAULT NULL, action VARCHAR(20) NOT NULL, occurred_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_F94453C4C1289ECC (interet_id), INDEX IDX_F94453C410DAF24A (actor_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE manifestation_interet ADD CONSTRAINT FK_809BCD36BE6CAE90 FOREIGN KEY (mission_id) REFERENCES mission (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE manifestation_interet ADD CONSTRAINT FK_809BCD36D2C13886 FOREIGN KEY (tih_id) REFERENCES tih (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE manifestation_interet_event ADD CONSTRAINT FK_F94453C4C1289ECC FOREIGN KEY (interet_id) REFERENCES manifestation_interet (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE manifestation_interet_event ADD CONSTRAINT FK_F94453C410DAF24A FOREIGN KEY (actor_id) REFERENCES user (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE manifestation_interet DROP FOREIGN KEY FK_809BCD36BE6CAE90');
        $this->addSql('ALTER TABLE manifestation_interet DROP FOREIGN KEY FK_809BCD36D2C13886');
        $this->addSql('ALTER TABLE manifestation_interet_event DROP FOREIGN KEY FK_F94453C4C1289ECC');
        $this->addSql('ALTER TABLE manifestation_interet_event DROP FOREIGN KEY FK_F94453C410DAF24A');
        $this->addSql('DROP TABLE manifestation_interet');
        $this->addSql('DROP TABLE manifestation_interet_event');
    }
}
