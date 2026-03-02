<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260222213500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add processed status fields to contact_message table';
    }

    public function up(Schema $schema): void
    {
        if (!$this->columnExists('contact_message', 'is_processed')) {
            $this->addSql('ALTER TABLE contact_message ADD is_processed TINYINT(1) NOT NULL DEFAULT 0');
        }

        if (!$this->columnExists('contact_message', 'processed_at')) {
            $this->addSql('ALTER TABLE contact_message ADD processed_at DATETIME DEFAULT NULL');
        }
    }

    public function down(Schema $schema): void
    {
        if ($this->columnExists('contact_message', 'processed_at')) {
            $this->addSql('ALTER TABLE contact_message DROP processed_at');
        }

        if ($this->columnExists('contact_message', 'is_processed')) {
            $this->addSql('ALTER TABLE contact_message DROP is_processed');
        }
    }

    private function columnExists(string $table, string $column): bool
    {
        $result = $this->connection->fetchOne(
            'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
            [$table, $column]
        );

        return (int) $result > 0;
    }
}
