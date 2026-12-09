<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261208123633 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add full name and phone columns to existing users.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'ALTER TABLE users ADD full_name VARCHAR(180) DEFAULT NULL'
        );

        $this->addSql(
            'ALTER TABLE users ADD phone VARCHAR(20) DEFAULT NULL'
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE users DROP full_name');
        $this->addSql('ALTER TABLE users DROP phone');
    }
}
