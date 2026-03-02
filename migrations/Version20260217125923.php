<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260217125923 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Deprecated duplicate migration kept as no-op to preserve migration history';
    }

    public function up(Schema $schema): void
    {
        // Intentionally left blank.
        // This migration was accidentally duplicated and caused "table already exists" failures.
        // Keeping it as a no-op preserves version continuity safely.
    }

    public function down(Schema $schema): void
    {
        // Intentionally left blank.
    }
}
