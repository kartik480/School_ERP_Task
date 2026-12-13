<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const STATUSES = "'PRESENT','ABSENT','LATE','EXCUSED'";

    public function up(): void
    {
        // Every child table carries school_id and references its parents by (id, school_id),
        // so a row can never point at a parent that belongs to another school.
        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools');
            $table->string('name', 50);
            $table->timestamps();
            $table->unique(['school_id', 'name']);
            $table->unique(['id', 'school_id']);
        });

        Schema::create('teacher_class_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('teacher_id');
            $table->unsignedBigInteger('class_id');
            $table->unique(['teacher_id', 'class_id']);
            $table->foreign(['teacher_id', 'school_id'])->references(['id', 'school_id'])->on('users');
            $table->foreign(['class_id', 'school_id'])->references(['id', 'school_id'])->on('classes');
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('class_id');
            $table->string('name', 100);
            $table->timestamps();
            $table->unique(['id', 'school_id']);
            $table->unique(['id', 'class_id']);
            $table->foreign(['class_id', 'school_id'])->references(['id', 'school_id'])->on('classes');
        });

        Schema::create('attendance_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('student_id');
            $table->date('date');
            $table->string('status', 16);
            $table->timestamps();
            $table->unique(['student_id', 'date']);
            $table->unique(['id', 'school_id']);
            $table->unique(['id', 'class_id']);
            $table->index(['class_id', 'date']);
            $table->foreign(['class_id', 'school_id'])->references(['id', 'school_id'])->on('classes');
            $table->foreign(['student_id', 'class_id'])->references(['id', 'class_id'])->on('students');
        });
        DB::statement('ALTER TABLE attendance_entries ADD CONSTRAINT attendance_status_chk CHECK (status IN ('.self::STATUSES.'))');

        Schema::create('correction_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('attendance_entry_id');
            $table->unsignedBigInteger('requested_by');
            $table->dateTime('requested_at');
            $table->string('original_status', 16);
            $table->string('proposed_status', 16);
            $table->string('reason', 500);
            $table->string('status', 16)->default('PENDING');
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->string('decision_note', 500)->nullable();
            // One PENDING request per entry: NULL for non-pending rows, and NULLs never collide in a UNIQUE index.
            $table->unsignedBigInteger('pending_key')->nullable()
                ->storedAs("IF(status = 'PENDING', attendance_entry_id, NULL)")->unique();
            $table->timestamps();
            $table->unique(['id', 'school_id']);
            $table->index(['school_id', 'status', 'requested_at']);
            $table->foreign(['attendance_entry_id', 'school_id'])->references(['id', 'school_id'])->on('attendance_entries');
            $table->foreign(['attendance_entry_id', 'class_id'])->references(['id', 'class_id'])->on('attendance_entries');
            $table->foreign(['requested_by', 'school_id'])->references(['id', 'school_id'])->on('users');
            $table->foreign(['decided_by', 'school_id'])->references(['id', 'school_id'])->on('users');
        });
        $s = self::STATUSES;
        DB::statement('ALTER TABLE correction_requests
            ADD CONSTRAINT cr_status_differs_chk CHECK (original_status <> proposed_status),
            ADD CONSTRAINT cr_statuses_chk CHECK (original_status IN ('.$s.') AND proposed_status IN ('.$s.')),
            ADD CONSTRAINT cr_reason_len_chk CHECK (CHAR_LENGTH(reason) BETWEEN 5 AND 500),
            ADD CONSTRAINT cr_state_chk CHECK (status IN (\'PENDING\',\'APPROVED\',\'REJECTED\')),
            ADD CONSTRAINT cr_decision_chk CHECK (
                (status = \'PENDING\' AND decided_by IS NULL AND decided_at IS NULL)
                OR (status <> \'PENDING\' AND decided_by IS NOT NULL AND decided_at IS NOT NULL))');

        Schema::create('decision_audits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('correction_request_id')->unique(); // one audit row per decision
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('requested_by');
            $table->unsignedBigInteger('decided_by');
            $table->dateTime('requested_at');
            $table->dateTime('decided_at');
            $table->string('original_status', 16);
            $table->string('proposed_status', 16);
            $table->string('final_attendance_status', 16);
            $table->string('decision', 16);
            $table->string('note', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();
            // Plain RESTRICT foreign keys (no cascades) so history cannot be removed via parents.
            $table->foreign(['correction_request_id', 'school_id'])->references(['id', 'school_id'])->on('correction_requests');
            $table->foreign(['requested_by', 'school_id'])->references(['id', 'school_id'])->on('users');
            $table->foreign(['decided_by', 'school_id'])->references(['id', 'school_id'])->on('users');
        });
        DB::statement("ALTER TABLE decision_audits ADD CONSTRAINT da_decision_chk CHECK (
            (decision = 'APPROVED' AND final_attendance_status = proposed_status)
            OR (decision = 'REJECTED' AND final_attendance_status = original_status))");

        foreach (['UPDATE', 'DELETE'] as $op) {
            DB::unprepared("CREATE TRIGGER decision_audits_no_{$op} BEFORE {$op} ON decision_audits FOR EACH ROW
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'decision_audits is append-only'");
        }
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS decision_audits_no_UPDATE');
        DB::unprepared('DROP TRIGGER IF EXISTS decision_audits_no_DELETE');
        foreach (['decision_audits', 'correction_requests', 'attendance_entries', 'students', 'teacher_class_assignments', 'classes'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
