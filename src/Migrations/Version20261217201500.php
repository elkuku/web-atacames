<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217201500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Keep only the Spanish description of a business';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE business RENAME COLUMN description_es TO description');
        $this->addSql('ALTER TABLE business DROP description_en');
        $this->addSql('ALTER TABLE business DROP description_de');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE business RENAME COLUMN description TO description_es');
        $this->addSql('ALTER TABLE business ADD description_en TEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE business ADD description_de TEXT DEFAULT NULL');
    }
}
