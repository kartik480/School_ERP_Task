<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus as S;
use App\Enums\CorrectionStatus;
use App\Models\AttendanceEntry;
use App\Models\CorrectionRequest;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\CorrectionDecisionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /** Fictional demo password; this seeder never runs in production, so it is never a real credential. */
    public const DEMO_PASSWORD = 'demo-password-123';

    public function run(CorrectionDecisionService $decisions): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('The demo seeder refuses to run when APP_ENV=production.');
        }

        DB::transaction(function () use ($decisions) {
            $maple = $this->school('Maple Grove Academy', 'maple', 'Priya Principal',
                ['Tom Teacher' => 'tom', 'Tara Teacher' => 'tara'],
                ['5A' => 'tom', '5B' => 'tom', '6A' => 'tara']); // Tom is NOT assigned to 6A
            $river = $this->school('Riverside School', 'riverside', 'Rafael Principal',
                ['Rita Teacher' => 'rita'],
                ['7A' => 'rita', '7B' => 'rita', '8A' => null]); // nobody teaches 8A

            $this->requestsFor($maple, $decisions, 'tom@maple.test');
            $this->requestsFor($river, $decisions, 'rita@riverside.test');
        });
    }

    /** @return array{school: School, principal: User, entries: \Illuminate\Support\Collection} */
    private function school(string $name, string $slug, string $principalName, array $teachers, array $classes): array
    {
        $school = School::create(['name' => $name]);
        $make = fn (string $n, string $handle, string $role) => User::create([
            'school_id' => $school->id, 'name' => $n, 'email' => "$handle@$slug.test",
            'password' => self::DEMO_PASSWORD, 'role' => $role,
        ]);
        $principal = $make($principalName, 'principal', 'PRINCIPAL');
        $teacherModels = [];
        foreach ($teachers as $teacherName => $handle) {
            $teacherModels[$handle] = $make($teacherName, $handle, 'TEACHER');
        }

        $entries = collect();
        $names = ['Ava', 'Ben', 'Chloe', 'Dev', 'Ella', 'Finn', 'Grace', 'Hugo'];
        $i = 0;
        foreach ($classes as $className => $handle) {
            $class = SchoolClass::create(['school_id' => $school->id, 'name' => $className]);
            if ($handle) {
                $teacherModels[$handle]->assignedClasses()->attach($class->id, ['school_id' => $school->id]);
            }
            foreach (array_slice($names, 0, 4) as $n) {
                $student = Student::create(['school_id' => $school->id, 'class_id' => $class->id, 'name' => "$n $className"]);
                foreach ([1, 2, 3, 4, 5, 45] as $daysAgo) { // 45 days: outside the correction window
                    $entries->push(AttendanceEntry::create([
                        'school_id' => $school->id, 'class_id' => $class->id, 'student_id' => $student->id,
                        'date' => today()->subDays($daysAgo),
                        'status' => [S::Present, S::Present, S::Absent, S::Late, S::Excused][$i++ % 5],
                    ]));
                }
            }
        }

        return compact('school', 'principal', 'entries');
    }

    /** One pending, one approved, one rejected request on the teacher's own classes. */
    private function requestsFor(array $s, CorrectionDecisionService $decisions, string $teacherEmail): void
    {
        $teacher = User::where('email', $teacherEmail)->first();
        $mine = $s['entries']->filter(fn ($e) => $e->date->gt(today()->subDays(10))
            && $teacher->assignedClasses()->whereKey($e->class_id)->exists())->values();

        $created = [];
        foreach ([[0, 'Marked absent by mistake, was in class.'], [1, 'Arrived late, not on time as recorded.'], [2, 'Parent supplied a medical note.']] as [$n, $reason]) {
            $entry = $mine[$n * 6]->fresh();
            $created[] = CorrectionRequest::create([
                'school_id' => $s['school']->id, 'class_id' => $entry->class_id, 'attendance_entry_id' => $entry->id,
                'requested_by' => $teacher->id, 'requested_at' => now()->subHours(3 - $n), 'reason' => $reason,
                'original_status' => $entry->status,
                'proposed_status' => $entry->status === S::Present ? S::Late : S::Present,
            ]);
        }
        $decisions->decide($s['principal'], $created[1]->id, CorrectionStatus::Approved);
        $decisions->decide($s['principal'], $created[2]->id, CorrectionStatus::Rejected, 'Please attach the note first.');
    }
}
