<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20251211171440 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Alter createdAt column to DATETIME_IMMUTABLE in category';
    }

    public function up(Schema $schema): void
    {
        // Only alter created_at column
        $this->addSql('ALTER TABLE category CHANGE created_at created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
    }

    public function down(Schema $schema): void
    {
        // Revert created_at column change
        $this->addSql('ALTER TABLE category CHANGE created_at created_at DATETIME NOT NULL');
    }
}
