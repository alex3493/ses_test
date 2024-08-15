<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20240815222836 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Seed admin user';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $pass = '$2y$13$cPs262Yfa67OJMjZaURCWOfdz0S94oi1BiWZvml7cYt54GMTh2siG'; // "password"
        $this->addSql("INSERT INTO `user` (id,email,password,name,roles,created)
                       VALUES ('26d83333-0224-11eb-961f-0242ac120002','admin@sesame.com','{$pass}','','[\"ROLE_ADMIN\"]','2024-07-01 12:00:00');");
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs

    }
}
