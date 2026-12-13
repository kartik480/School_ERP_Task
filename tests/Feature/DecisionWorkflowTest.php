<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\CorrectionStatus;
use App\Models\CorrectionRequest;
use App\Models\DecisionAudit;
use App\Services\CorrectionDecisionService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Tests\Support\BuildsScenario;
use Tests\TestCase;

class DecisionWorkflowTest extends TestCase
{
    use BuildsScenario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildScenario();
    }

    public function test_approval_updates_attendance_request_and_writes_one_audit_row(): void
    {
        $req = $this->pendingRequest($this->s['entryA1']);

        $this->actingAs($this->s['principalA'])->post(route('principal.approve', $req))->assertRedirect()->assertSessionHas('success');

        $req->refresh();
        $this->assertSame(CorrectionStatus::Approved, $req->status);
        $this->assertSame($this->s['principalA']->id, $req->decided_by);
        $this->assertSame(AttendanceStatus::Present, $this->s['entryA1']->fresh()->status);
        $this->assertSame(1, DecisionAudit::count());
        $audit = DecisionAudit::first();
        $this->assertSame(AttendanceStatus::Present, $audit->final_attendance_status);
        $this->assertSame(CorrectionStatus::Approved, $audit->decision);
        $this->assertSame($req->requested_by, $audit->requested_by);
    }

    public function test_rejection_keeps_attendance_and_writes_one_audit_row(): void
    {
        $req = $this->pendingRequest($this->s['entryA1']);

        $this->actingAs($this->s['principalA'])->post(route('principal.reject', $req), ['note' => 'No evidence'])->assertSessionHas('success');

        $this->assertSame(CorrectionStatus::Rejected, $req->fresh()->status);
        $this->assertSame('No evidence', $req->fresh()->decision_note);
        $this->assertSame(AttendanceStatus::Absent, $this->s['entryA1']->fresh()->status);
        $this->assertSame(1, DecisionAudit::count());
        $this->assertSame(AttendanceStatus::Absent, DecisionAudit::first()->final_attendance_status);
    }

    public function test_repeated_decision_returns_409_and_no_second_audit_row(): void
    {
        $req = $this->pendingRequest($this->s['entryA1']);
        $this->actingAs($this->s['principalA'])->post(route('principal.approve', $req));

        $this->post(route('principal.approve', $req))->assertStatus(409)->assertSee('already approved');
        $this->post(route('principal.reject', $req))->assertStatus(409);

        $this->assertSame(1, DecisionAudit::count());
        $this->assertSame(CorrectionStatus::Approved, $req->fresh()->status);
    }

    public function test_competing_decisions_from_two_real_connections_leave_one_outcome(): void
    {
        $req = $this->pendingRequest($this->s['entryA1']);
        $principal = $this->s['principalA'];
        config(['database.connections.mysql_b' => config('database.connections.mysql')]);
        $b = DB::connection('mysql_b');

        // Connection B opens a transaction and locks the request row (what an in-flight decision does).
        $b->beginTransaction();
        $b->table('correction_requests')->where('id', $req->id)->lockForUpdate()->first();

        // A separate OS process (its own connection) tries to REJECT at the same time; it must wait on B's lock.
        $child = proc_open(
            [PHP_BINARY, base_path('tests/Support/decide_child.php'), (string) $principal->id, (string) $req->id, 'REJECTED'],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path(),
            array_merge(getenv(), ['APP_ENV' => 'testing', 'DB_DATABASE' => config('database.connections.mysql.database'), 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array']),
        );
        sleep(2); // let the child reach the locked row

        // B approves inside its open transaction, then commits and releases the lock.
        DB::setDefaultConnection('mysql_b');
        app(CorrectionDecisionService::class)->decide($principal, $req->id, CorrectionStatus::Approved);
        DB::setDefaultConnection('mysql');
        $b->commit();

        $output = trim(stream_get_contents($pipes[1]).stream_get_contents($pipes[2]));
        proc_close($child);

        $this->assertStringContainsString('409', $output, $output);
        $this->assertSame(CorrectionStatus::Approved, $req->fresh()->status);
        $this->assertSame(AttendanceStatus::Present, $this->s['entryA1']->fresh()->status);
        $this->assertSame(1, DecisionAudit::count());
        $this->assertSame('APPROVED', DecisionAudit::first()->decision->value);
    }

    public function test_decision_is_blocked_when_attendance_changed_after_the_request(): void
    {
        $req = $this->pendingRequest($this->s['entryA1']);
        $this->s['entryA1']->update(['status' => AttendanceStatus::Late]);

        $this->actingAs($this->s['principalA'])->post(route('principal.approve', $req))->assertSessionHas('error');

        $this->assertSame(CorrectionStatus::Pending, $req->fresh()->status);
        $this->assertSame(AttendanceStatus::Late, $this->s['entryA1']->fresh()->status);
        $this->assertSame(0, DecisionAudit::count());
    }

    public function test_service_rolls_back_everything_if_the_audit_insert_fails(): void
    {
        $req = $this->pendingRequest($this->s['entryA1']);
        DB::unprepared("CREATE TRIGGER t_fail BEFORE INSERT ON decision_audits FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'boom'");

        try {
            app(CorrectionDecisionService::class)->decide($this->s['principalA'], $req->id, CorrectionStatus::Approved);
            $this->fail('expected failure');
        } catch (QueryException) {
        } finally {
            DB::unprepared('DROP TRIGGER t_fail');
        }

        $this->assertSame(CorrectionStatus::Pending, $req->fresh()->status);
        $this->assertSame(AttendanceStatus::Absent, $this->s['entryA1']->fresh()->status);
    }

    public function test_duplicate_pending_request_is_rejected_by_form_and_by_database(): void
    {
        $this->actingAs($this->s['teacherA'])->post(route('teacher.correction.store', $this->s['entryA1']), ['proposed_status' => 'PRESENT', 'reason' => 'Was in class'])
            ->assertRedirect(route('teacher.entries'));
        $this->post(route('teacher.correction.store', $this->s['entryA1']), ['proposed_status' => 'LATE', 'reason' => 'Another try'])
            ->assertSessionHasErrors('proposed_status');
        $this->assertSame(1, CorrectionRequest::count());

        $this->expectException(QueryException::class); // DB-level: unique pending_key
        $this->pendingRequest($this->s['entryA1']);
    }

    public function test_correction_form_validates_reason_and_status(): void
    {
        $url = route('teacher.correction.store', $this->s['entryA1']);
        $this->actingAs($this->s['teacherA'])->post($url, ['proposed_status' => 'ABSENT', 'reason' => 'Same status'])->assertSessionHasErrors('proposed_status');
        $this->post($url, ['proposed_status' => 'PRESENT', 'reason' => 'abc'])->assertSessionHasErrors('reason');
        $this->post($url, ['proposed_status' => 'NOPE', 'reason' => 'Valid reason'])->assertSessionHasErrors('proposed_status');
    }

    public function test_entries_older_than_the_window_cannot_be_corrected(): void
    {
        $old = $this->entry(\App\Models\Student::where('class_id', $this->s['entryA1']->class_id)->first(), today()->subDays(31), AttendanceStatus::Late);

        $this->actingAs($this->s['teacherA'])->post(route('teacher.correction.store', $old), ['proposed_status' => 'PRESENT', 'reason' => 'Was in class'])
            ->assertSessionHasErrors('proposed_status');
        $this->assertSame(0, CorrectionRequest::count());

        $edge = $this->entry(\App\Models\Student::where('class_id', $this->s['entryA1']->class_id)->first(), today()->subDays(30), AttendanceStatus::Late);
        $this->post(route('teacher.correction.store', $edge), ['proposed_status' => 'PRESENT', 'reason' => 'Was in class'])->assertSessionDoesntHaveErrors();
    }

    public function test_audit_rows_cannot_be_updated_or_deleted(): void
    {
        $req = $this->pendingRequest($this->s['entryA1']);
        app(CorrectionDecisionService::class)->decide($this->s['principalA'], $req->id, CorrectionStatus::Approved);

        foreach (['UPDATE decision_audits SET note = \'x\'', 'DELETE FROM decision_audits'] as $sql) {
            try {
                DB::statement($sql);
                $this->fail("$sql should be blocked");
            } catch (QueryException $e) {
                $this->assertStringContainsString('append-only', $e->getMessage());
            }
        }
        $this->assertSame(1, DecisionAudit::count());
    }

    public function test_database_rejects_cross_school_links_and_same_status_requests(): void
    {
        $this->expectException(QueryException::class); // class of school B on an entry of school A
        DB::table('correction_requests')->insert([
            'school_id' => $this->s['schoolB']->id, 'class_id' => $this->s['entryA1']->class_id, 'attendance_entry_id' => $this->s['entryA1']->id,
            'requested_by' => $this->s['teacherB']->id, 'requested_at' => now(), 'original_status' => 'ABSENT',
            'proposed_status' => 'PRESENT', 'reason' => 'cross school',
        ]);
    }

    public function test_database_rejects_identical_original_and_proposed_status(): void
    {
        $this->expectException(QueryException::class);
        DB::table('correction_requests')->insert([
            'school_id' => $this->s['entryA1']->school_id, 'class_id' => $this->s['entryA1']->class_id, 'attendance_entry_id' => $this->s['entryA1']->id,
            'requested_by' => $this->s['teacherA']->id, 'requested_at' => now(), 'original_status' => 'ABSENT',
            'proposed_status' => 'ABSENT', 'reason' => 'same status',
        ]);
    }
}
