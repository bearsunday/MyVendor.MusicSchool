<?php

declare(strict_types=1);

namespace Music\School\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;

final class Version20261222000001 extends AbstractMigration
{
    private const array TABLES = [
        'payments',
        'recital_entries',
        'recitals',
        'trial_requests',
        'notebooks',
        'attendances',
        'makeup_bookings',
        'slots',
        'teacher_leaves',
        'lesson_absences',
        'student_lessons',
        'students',
        'office_users',
        'teachers',
        'guardians',
    ];

    #[Override]
    public function getDescription(): string
    {
        return 'Create the music school tables';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        $guardians = $schema->createTable('guardians');
        $guardians->addColumn('id', 'string', ['length' => 36]);
        $guardians->addColumn('name', 'string', ['length' => 50]);
        $guardians->addColumn('phone', 'string', ['length' => 20]);
        $guardians->addColumn('password_hash', 'string', ['length' => 255]);
        $guardians->setPrimaryKey(['id']);
        $guardians->addUniqueIndex(['phone'], 'uq_guardians_phone');

        $teachers = $schema->createTable('teachers');
        $teachers->addColumn('id', 'string', ['length' => 36]);
        $teachers->addColumn('name', 'string', ['length' => 50]);
        $teachers->addColumn('login_id', 'string', ['length' => 50]);
        $teachers->addColumn('password_hash', 'string', ['length' => 255]);
        $teachers->setPrimaryKey(['id']);
        $teachers->addUniqueIndex(['login_id'], 'uq_teachers_login');

        $office = $schema->createTable('office_users');
        $office->addColumn('id', 'string', ['length' => 36]);
        $office->addColumn('name', 'string', ['length' => 50]);
        $office->addColumn('login_id', 'string', ['length' => 50]);
        $office->addColumn('password_hash', 'string', ['length' => 255]);
        $office->setPrimaryKey(['id']);
        $office->addUniqueIndex(['login_id'], 'uq_office_users_login');

        $students = $schema->createTable('students');
        $students->addColumn('id', 'string', ['length' => 36]);
        $students->addColumn('name', 'string', ['length' => 50]);
        $students->addColumn('guardian_id', 'string', ['length' => 36]);
        $students->addColumn('enrolled_on', 'string', ['length' => 10]);
        $students->addColumn('withdrawn_on', 'string', ['length' => 10, 'notnull' => false]);
        $students->setPrimaryKey(['id']);
        $students->addUniqueIndex(['guardian_id', 'name'], 'uq_students_guardian_name');
        $students->addForeignKeyConstraint('guardians', ['guardian_id'], ['id'], [], 'fk_students_guardian');

        $lessons = $schema->createTable('student_lessons');
        $lessons->addColumn('student_id', 'string', ['length' => 36]);
        $lessons->addColumn('teacher_id', 'string', ['length' => 36]);
        $lessons->addColumn('weekday', 'string', ['length' => 3]);
        $lessons->addColumn('start_time', 'string', ['length' => 5]);
        $lessons->addColumn('from_date', 'string', ['length' => 10]);
        $lessons->addColumn('until_date', 'string', ['length' => 10, 'notnull' => false]);
        $lessons->addIndex(['student_id'], 'idx_lessons_student');
        $lessons->addForeignKeyConstraint('students', ['student_id'], ['id'], [], 'fk_lessons_student');
        $lessons->addForeignKeyConstraint('teachers', ['teacher_id'], ['id'], [], 'fk_lessons_teacher');

        $absences = $schema->createTable('lesson_absences');
        $absences->addColumn('lesson_id', 'string', ['length' => 80]);
        $absences->addColumn('reported_at', 'string', ['length' => 30]);
        $absences->setPrimaryKey(['lesson_id']);

        $leaves = $schema->createTable('teacher_leaves');
        $leaves->addColumn('teacher_id', 'string', ['length' => 36]);
        $leaves->addColumn('leave_date', 'string', ['length' => 10]);
        $leaves->setPrimaryKey(['teacher_id', 'leave_date']);
        $leaves->addForeignKeyConstraint('teachers', ['teacher_id'], ['id'], [], 'fk_leaves_teacher');

        $slots = $schema->createTable('slots');
        $slots->addColumn('id', 'string', ['length' => 36]);
        $slots->addColumn('teacher_id', 'string', ['length' => 36]);
        $slots->addColumn('slot_date', 'string', ['length' => 10]);
        $slots->addColumn('start_time', 'string', ['length' => 5]);
        $slots->setPrimaryKey(['id']);
        $slots->addUniqueIndex(['teacher_id', 'slot_date', 'start_time'], 'uq_slots_time');
        $slots->addForeignKeyConstraint('teachers', ['teacher_id'], ['id'], [], 'fk_slots_teacher');

        $bookings = $schema->createTable('makeup_bookings');
        $bookings->addColumn('slot_id', 'string', ['length' => 36]);
        $bookings->addColumn('origin_lesson_id', 'string', ['length' => 80]);
        $bookings->addColumn('student_id', 'string', ['length' => 36]);
        $bookings->setPrimaryKey(['slot_id']);
        $bookings->addUniqueIndex(['origin_lesson_id'], 'uq_bookings_origin');
        $bookings->addForeignKeyConstraint('slots', ['slot_id'], ['id'], [], 'fk_bookings_slot');
        $bookings->addForeignKeyConstraint('students', ['student_id'], ['id'], [], 'fk_bookings_student');

        $attendances = $schema->createTable('attendances');
        $attendances->addColumn('lesson_id', 'string', ['length' => 80]);
        $attendances->addColumn('value', 'string', ['length' => 10]);
        $attendances->setPrimaryKey(['lesson_id']);

        $notebooks = $schema->createTable('notebooks');
        $notebooks->addColumn('lesson_id', 'string', ['length' => 80]);
        $notebooks->addColumn('body', 'text');
        $notebooks->addColumn('reply_body', 'text', ['notnull' => false]);
        $notebooks->setPrimaryKey(['lesson_id']);

        $trials = $schema->createTable('trial_requests');
        $trials->addColumn('id', 'string', ['length' => 36]);
        $trials->addColumn('name', 'string', ['length' => 50]);
        $trials->addColumn('phone', 'string', ['length' => 20]);
        $trials->addColumn('note', 'text', ['notnull' => false]);
        $trials->addColumn('teacher_id', 'string', ['length' => 36, 'notnull' => false]);
        $trials->addColumn('trial_date', 'string', ['length' => 10, 'notnull' => false]);
        $trials->addColumn('start_time', 'string', ['length' => 5, 'notnull' => false]);
        $trials->addColumn('created_at', 'string', ['length' => 30]);
        $trials->setPrimaryKey(['id']);
        $trials->addUniqueIndex(['name', 'phone'], 'uq_trials_applicant');

        $recitals = $schema->createTable('recitals');
        $recitals->addColumn('id', 'string', ['length' => 36]);
        $recitals->addColumn('name', 'string', ['length' => 100]);
        $recitals->addColumn('held_at', 'string', ['length' => 16]);
        $recitals->addColumn('capacity', 'integer');
        $recitals->setPrimaryKey(['id']);
        $recitals->addUniqueIndex(['name', 'held_at'], 'uq_recitals_name_held');

        $entries = $schema->createTable('recital_entries');
        $entries->addColumn('recital_id', 'string', ['length' => 36]);
        $entries->addColumn('student_id', 'string', ['length' => 36]);
        $entries->addColumn('order_no', 'integer', ['notnull' => false]);
        $entries->setPrimaryKey(['recital_id', 'student_id']);
        $entries->addUniqueIndex(['recital_id', 'order_no'], 'uq_entries_order');
        $entries->addForeignKeyConstraint('recitals', ['recital_id'], ['id'], [], 'fk_entries_recital');
        $entries->addForeignKeyConstraint('students', ['student_id'], ['id'], [], 'fk_entries_student');

        $payments = $schema->createTable('payments');
        $payments->addColumn('student_id', 'string', ['length' => 36]);
        $payments->addColumn('month', 'string', ['length' => 7]);
        $payments->addColumn('amount', 'integer');
        $payments->addColumn('paid_date', 'string', ['length' => 10]);
        $payments->setPrimaryKey(['student_id', 'month']);
        $payments->addForeignKeyConstraint('students', ['student_id'], ['id'], [], 'fk_payments_student');
    }

    #[Override]
    public function postUp(Schema $schema): void
    {
        $this->connection->executeStatement('CREATE UNIQUE INDEX uq_lessons_active_student ON student_lessons (student_id) WHERE until_date IS NULL');
        $this->connection->executeStatement('CREATE UNIQUE INDEX uq_lessons_active_time ON student_lessons (teacher_id, weekday, start_time) WHERE until_date IS NULL');
    }

    #[Override]
    public function down(Schema $schema): void
    {
        foreach (self::TABLES as $table) {
            $schema->dropTable($table);
        }
    }
}
