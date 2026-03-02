<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260221221500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Refactor payments to be linked to rendez_vous and add payment flags on rendez_vous';
    }

    public function up(Schema $schema): void
    {
        if (!$this->columnExists('rendez_vous', 'is_paid')) {
            $this->addSql('ALTER TABLE rendez_vous ADD is_paid TINYINT(1) NOT NULL DEFAULT 0');
        }
        if (!$this->columnExists('rendez_vous', 'paid_at')) {
            $this->addSql('ALTER TABLE rendez_vous ADD paid_at DATETIME DEFAULT NULL');
        }

        if (!$this->columnExists('payment', 'rendez_vous_id')) {
            $this->addSql('ALTER TABLE payment ADD rendez_vous_id INT DEFAULT NULL');
        }
        if (!$this->columnExists('payment', 'montant')) {
            $this->addSql('ALTER TABLE payment ADD montant NUMERIC(8, 2) NOT NULL DEFAULT 0');
        }
        if (!$this->columnExists('payment', 'mode')) {
            $this->addSql("ALTER TABLE payment ADD mode VARCHAR(20) NOT NULL DEFAULT 'Espèces'");
        }
        if (!$this->columnExists('payment', 'encaisse_par_id')) {
            $this->addSql('ALTER TABLE payment ADD encaisse_par_id INT DEFAULT NULL');
        }

        if ($this->columnExists('payment', 'patient_id') && $this->columnExists('payment', 'rendez_vous_id')) {
            $this->addSql('UPDATE payment p INNER JOIN rendez_vous r ON r.patient_id = p.patient_id SET p.rendez_vous_id = r.id WHERE p.rendez_vous_id IS NULL');
        }
        if ($this->columnExists('payment', 'created_by_id') && $this->columnExists('payment', 'encaisse_par_id')) {
            $this->addSql('UPDATE payment SET encaisse_par_id = created_by_id WHERE encaisse_par_id IS NULL');
        }
        if ($this->columnExists('payment', 'amount') && $this->columnExists('payment', 'montant')) {
            $this->addSql('UPDATE payment SET montant = amount WHERE montant = 0');
        }
        if ($this->columnExists('payment', 'payment_method') && $this->columnExists('payment', 'mode')) {
            $this->addSql("UPDATE payment SET mode = CASE payment_method WHEN 'cash' THEN 'Espèces' WHEN 'card' THEN 'Carte' ELSE 'Espèces' END");
        }

        if ($this->columnExists('payment', 'rendez_vous_id')) {
            $this->addSql('DELETE p1 FROM payment p1 INNER JOIN payment p2 ON p1.id > p2.id AND p1.rendez_vous_id = p2.rendez_vous_id WHERE p1.rendez_vous_id IS NOT NULL');
            $this->addSql('DELETE FROM payment WHERE rendez_vous_id IS NULL');
            $this->addSql('ALTER TABLE payment CHANGE rendez_vous_id rendez_vous_id INT NOT NULL');
        }
        if ($this->columnExists('payment', 'encaisse_par_id')) {
            $this->addSql('ALTER TABLE payment CHANGE encaisse_par_id encaisse_par_id INT NOT NULL');
        }

        if (!$this->indexExists('payment', 'UNIQ_6D28840D65E8AA0A')) {
            $this->addSql('CREATE UNIQUE INDEX UNIQ_6D28840D65E8AA0A ON payment (rendez_vous_id)');
        }
        if (!$this->indexExists('payment', 'IDX_6D28840D548932DA')) {
            $this->addSql('CREATE INDEX IDX_6D28840D548932DA ON payment (encaisse_par_id)');
        }
        if (!$this->foreignKeyExists('payment', 'FK_6D28840D65E8AA0A')) {
            $this->addSql('ALTER TABLE payment ADD CONSTRAINT FK_6D28840D65E8AA0A FOREIGN KEY (rendez_vous_id) REFERENCES rendez_vous (id) ON DELETE CASCADE');
        }
        if (!$this->foreignKeyExists('payment', 'FK_6D28840D548932DA')) {
            $this->addSql('ALTER TABLE payment ADD CONSTRAINT FK_6D28840D548932DA FOREIGN KEY (encaisse_par_id) REFERENCES `user` (id)');
        }

        if ($this->columnExists('rendez_vous', 'is_paid') && $this->columnExists('payment', 'rendez_vous_id')) {
            $this->addSql('UPDATE rendez_vous rv INNER JOIN payment p ON p.rendez_vous_id = rv.id SET rv.is_paid = 1, rv.paid_at = p.created_at');
        }

        if ($this->foreignKeyExists('payment', 'FK_6D28840D6B899279')) {
            $this->addSql('ALTER TABLE payment DROP FOREIGN KEY FK_6D28840D6B899279');
        }
        if ($this->foreignKeyExists('payment', 'FK_6D28840DB03A8386')) {
            $this->addSql('ALTER TABLE payment DROP FOREIGN KEY FK_6D28840DB03A8386');
        }
        if ($this->indexExists('payment', 'IDX_6D28840D6B899279')) {
            $this->addSql('DROP INDEX IDX_6D28840D6B899279 ON payment');
        }
        if ($this->indexExists('payment', 'IDX_6D28840DB03A8386')) {
            $this->addSql('DROP INDEX IDX_6D28840DB03A8386 ON payment');
        }

        $legacyColumns = ['patient_id', 'created_by_id', 'consultation', 'amount', 'payment_method', 'payment_date', 'invoice_number', 'notes'];
        foreach ($legacyColumns as $column) {
            if ($this->columnExists('payment', $column)) {
                $this->addSql(sprintf('ALTER TABLE payment DROP %s', $column));
            }
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE payment ADD patient_id INT NOT NULL, ADD created_by_id INT NOT NULL, ADD consultation VARCHAR(150) NOT NULL, ADD amount NUMERIC(10, 2) NOT NULL, ADD payment_method VARCHAR(20) NOT NULL, ADD payment_date DATETIME NOT NULL, ADD invoice_number VARCHAR(50) DEFAULT NULL, ADD notes LONGTEXT DEFAULT NULL');
        $this->addSql("UPDATE payment p INNER JOIN rendez_vous r ON p.rendez_vous_id = r.id SET p.patient_id = r.patient_id, p.created_by_id = p.encaisse_par_id, p.consultation = IFNULL(r.service_type, IFNULL(r.motif, 'Consultation')), p.amount = p.montant, p.payment_method = CASE p.mode WHEN 'Carte' THEN 'card' ELSE 'cash' END, p.payment_date = p.created_at");
        $this->addSql('ALTER TABLE payment ADD CONSTRAINT FK_6D28840D6B899279 FOREIGN KEY (patient_id) REFERENCES patient (id)');
        $this->addSql('ALTER TABLE payment ADD CONSTRAINT FK_6D28840DB03A8386 FOREIGN KEY (created_by_id) REFERENCES `user` (id)');
        $this->addSql('CREATE INDEX IDX_6D28840D6B899279 ON payment (patient_id)');
        $this->addSql('CREATE INDEX IDX_6D28840DB03A8386 ON payment (created_by_id)');

        $this->addSql('ALTER TABLE payment DROP FOREIGN KEY FK_6D28840D65E8AA0A');
        $this->addSql('ALTER TABLE payment DROP FOREIGN KEY FK_6D28840D548932DA');
        $this->addSql('DROP INDEX UNIQ_6D28840D65E8AA0A ON payment');
        $this->addSql('DROP INDEX IDX_6D28840D548932DA ON payment');
        $this->addSql('ALTER TABLE payment DROP rendez_vous_id, DROP montant, DROP mode, DROP encaisse_par_id');

        $this->addSql('ALTER TABLE rendez_vous DROP is_paid, DROP paid_at');
    }

    private function columnExists(string $table, string $column): bool
    {
        $result = $this->connection->fetchOne(
            'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
            [$table, $column]
        );

        return (int) $result > 0;
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $result = $this->connection->fetchOne(
            'SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?',
            [$table, $indexName]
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
