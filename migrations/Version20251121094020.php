<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251121094020 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE saved_connections (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(255) NOT NULL, host VARCHAR(255) NOT NULL, port INTEGER NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_11E4AF0A5E237E06 ON saved_connections (name)');
        $this->addSql('CREATE TABLE saved_users (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, username VARCHAR(255) NOT NULL, password VARCHAR(255) NOT NULL, saved_connection_id INTEGER NOT NULL, CONSTRAINT FK_79507EF032E89FC3 FOREIGN KEY (saved_connection_id) REFERENCES saved_connections (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_79507EF032E89FC3 ON saved_users (saved_connection_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE saved_connections');
        $this->addSql('DROP TABLE saved_users');
    }
}
