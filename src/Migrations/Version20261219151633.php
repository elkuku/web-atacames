<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261219151633 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store when a daily menu was last saved';
    }

    public function up(Schema $schema): void
    {
        // The existing menus get the time of the migration.
        $this->addSql('ALTER TABLE lunch_menu ADD updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP NOT NULL');
        $this->addSql('ALTER TABLE lunch_menu ALTER updated_at DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE lunch_menu DROP updated_at');
    }
}
