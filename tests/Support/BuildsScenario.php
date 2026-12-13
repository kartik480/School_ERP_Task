<?php

namespace Tests\Support;

use App\Enums\AttendanceStatus;
use App\Models\AttendanceEntry;
use App\Models\CorrectionRequest;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;

/** Two schools. Teacher A is assigned to class A1 only; class A2 is in the same school but unassigned. */
trait BuildsScenario
{
    protected array $s = [];

    protected function buildScenario(): void
    {
        foreach (['A', 'B'] as $k) {
            $school = School::create(['name' => "School $k"]);
            $user = fn (string $role) => User::create([
                'school_id' => $school->id, 'name' => "$role $k", 'email' => strtolower($role)."$k@t.test",
                'password' => 'secret-pass', 'role' => $role,
            ]);
            $principal = $user('PRINCIPAL');
            $teacher = $user('TEACHER');
            $this->s["principal$k"] = $principal;
            $this->s["teacher$k"] = $teacher;
            $this->s["school$k"] = $school;
            foreach ([1, 2] as $n) {
                $class = SchoolClass::create(['school_id' => $school->id, 'name' => "Class $k$n"]);
                if ($n === 1) {
                    $teacher->assignedClasses()->attach($class->id, ['school_id' => $school->id]);
                }
                $student = Student::create(['school_id' => $school->id, 'class_id' => $class->id, 'name' => "Student $k$n"]);
                $this->s["entry$k$n"] = $this->entry($student, today()->subDay(), AttendanceStatus::Absent);
            }
        }
    }

    protected function entry(Student $student, $date, AttendanceStatus $status): AttendanceEntry
    {
        return AttendanceEntry::create([
            'school_id' => $student->school_id, 'class_id' => $student->class_id,
            'student_id' => $student->id, 'date' => $date, 'status' => $status,
        ]);
    }

    protected function pendingRequest(AttendanceEntry $entry, ?User $by = null): CorrectionRequest
    {
        return CorrectionRequest::create([
            'school_id' => $entry->school_id, 'class_id' => $entry->class_id, 'attendance_entry_id' => $entry->id,
            'requested_by' => ($by ?? User::where('school_id', $entry->school_id)->where('role', 'TEACHER')->first())->id,
            'requested_at' => now(), 'original_status' => $entry->status, 'proposed_status' => AttendanceStatus::Present,
            'reason' => 'Student was in class',
        ]);
    }
}
