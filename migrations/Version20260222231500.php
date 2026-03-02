<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260222231500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create ordonnance_medicale table';
    }

    public function up(Schema $schema): void
    {
        if (!$this->tableExists('ordonnance_medicale')) {
            $this->addSql('CREATE TABLE ordonnance_medicale (
            id INT AUTO_INCREMENT NOT NULL,
            patient_id INT NOT NULL,
            created_by_id INT NOT NULL,
            doctor_name VARCHAR(255) NOT NULL,
            doctor_title VARCHAR(150) NOT NULL,
            cabinet_name VARCHAR(255) NOT NULL,
            cabinet_address VARCHAR(255) DEFAULT NULL,
            cabinet_phone VARCHAR(50) DEFAULT NULL,
            prescription LONGTEXT NOT NULL,
            observations LONGTEXT DEFAULT NULL,
            prescribed_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME DEFAULT NULL,
            INDEX IDX_B1807A9F6B899279 (patient_id),
            INDEX IDX_B1807A9FB03A8386 (created_by_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        }

        if (!$this->foreignKeyExists('ordonnance_medicale', 'FK_B1807A9F6B899279')) {
            $this->addSql('ALTER TABLE ordonnance_medicale ADD CONSTRAINT FK_B1807A9F6B899279 FOREIGN KEY (patient_id) REFERENCES patient (id)');
        }
        if (!$this->foreignKeyExists('ordonnance_medicale', 'FK_B1807A9FB03A8386')) {
            $this->addSql('ALTER TABLE ordonnance_medicale ADD CONSTRAINT FK_B1807A9FB03A8386 FOREIGN KEY (created_by_id) REFERENCES `user` (id)');
        }
    }

    public function down(Schema $schema): void
    {
        if ($this->foreignKeyExists('ordonnance_medicale', 'FK_B1807A9F6B899279')) {
            $this->addSql('ALTER TABLE ordonnance_medicale DROP FOREIGN KEY FK_B1807A9F6B899279');
        }
        if ($this->foreignKeyExists('ordonnance_medicale', 'FK_B1807A9FB03A8386')) {
            $this->addSql('ALTER TABLE ordonnance_medicale DROP FOREIGN KEY FK_B1807A9FB03A8386');
        }
        if ($this->tableExists('ordonnance_medicale')) {
            $this->addSql('DROP TABLE ordonnance_medicale');
        }
    }

    private function tableExists(string $table): bool
    {
        $result = $this->connection->fetchOne(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?',
            [$table]
        );

        return (int) $result > 0;
    }

    private function foreignKeyExists(string $table, string $constraintName): bool
    {
        $result = $this->connection->fetchOne(
            'SELECT COUNT(*) FROM information_schema.table_constraints WHERE table_schema = DATABASE() AND table_name = ? AND constraint_name = ? AND constraint_type = "FOREIGN KEY"',
            [$table, $constraintName]
        );

        return (int) $result > 0;
    }
}
