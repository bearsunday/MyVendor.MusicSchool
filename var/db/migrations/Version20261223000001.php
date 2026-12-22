<?php

declare(strict_types=1);

namespace Music\School\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;

/** A student who has withdrawn no longer holds the name, so the student can be registered again. */
final class Version20261223000001 extends AbstractMigration
{
    #[Override]
    public function up(Schema $schema): void
    {
        $this->addSql('DROP INDEX uq_students_guardian_name');
        $this->addSql('CREATE UNIQUE INDEX uq_students_active_name ON students (guardian_id, name) WHERE withdrawn_on IS NULL');
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX uq_students_active_name');
        $this->addSql('CREATE UNIQUE INDEX uq_students_guardian_name ON students (guardian_id, name)');
    }
}
