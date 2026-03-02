<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260222225500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create certificat_medical table';
    }

    public function up(Schema $schema): void
    {
        if ($this->tableExists('patient') && $this->tableEngine('patient') !== 'InnoDB') {
            $this->addSql('ALTER TABLE patient ENGINE=InnoDB');
        }

        if (!$this->tableExists('certificat_medical')) {
            $this->addSql('CREATE TABLE certificat_medical (
            id INT AUTO_INCREMENT NOT NULL,
            patient_id INT NOT NULL,
            created_by_id INT NOT NULL,
            doctor_name VARCHAR(255) NOT NULL,
            doctor_title VARCHAR(150) NOT NULL,
            cabinet_name VARCHAR(255) NOT NULL,
            cabinet_address VARCHAR(255) DEFAULT NULL,
            cabinet_phone VARCHAR(50) DEFAULT NULL,
            rest_days INT DEFAULT NULL,
            rest_from DATE DEFAULT NULL,
            rest_to DATE DEFAULT NULL,
            examined_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME DEFAULT NULL,
            INDEX IDX_41F9759A6B899279 (patient_id),
            INDEX IDX_41F9759AB03A8386 (created_by_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        }

        if (!$this->foreignKeyExists('certificat_medical', 'FK_41F9759A6B899279')) {
            $this->addSql('ALTER TABLE certificat_medical ADD CONSTRAINT FK_41F9759A6B899279 FOREIGN KEY (patient_id) REFERENCES patient (id)');
        }
        if (!$this->foreignKeyExists('certificat_medical', 'FK_41F9759AB03A8386')) {
            $this->addSql('ALTER TABLE certificat_medical ADD CONSTRAINT FK_41F9759AB03A8386 FOREIGN KEY (created_by_id) REFERENCES `user` (id)');
        }
    }

    public function down(Schema $schema): void
    {
        if ($this->foreignKeyExists('certificat_medical', 'FK_41F9759A6B899279')) {
            $this->addSql('ALTER TABLE certificat_medical DROP FOREIGN KEY FK_41F9759A6B899279');
        }
        if ($this->foreignKeyExists('certificat_medical', 'FK_41F9759AB03A8386')) {
            $this->addSql('ALTER TABLE certificat_medical DROP FOREIGN KEY FK_41F9759AB03A8386');
        }
        if ($this->tableExists('certificat_medical')) {
            $this->addSql('DROP TABLE certificat_medical');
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

    private function tableEngine(string $table): ?string
    {
        $result = $this->connection->fetchOne(
            'SELECT ENGINE FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?',
            [$table]
        );

        return $result ? (string) $result : null;
    }
}
