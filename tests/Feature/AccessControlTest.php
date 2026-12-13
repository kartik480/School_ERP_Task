<?php

namespace Tests\Feature;

use App\Models\CorrectionRequest;
use App\Models\DecisionAudit;
use Tests\Support\BuildsScenario;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use BuildsScenario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildScenario();
    }

    public function test_teacher_list_only_shows_assigned_class_in_own_school(): void
    {
        $this->actingAs($this->s['teacherA'])->get(route('teacher.entries'))
            ->assertOk()->assertSee('Student A1')->assertDontSee('Student A2')->assertDontSee('Student B1');
    }

    public function test_teacher_cannot_view_or_request_correction_for_unassigned_class_in_same_school(): void
    {
        $entry = $this->s['entryA2'];
        $this->actingAs($this->s['teacherA'])->get(route('teacher.correction.create', $entry))->assertForbidden();
        $this->post(route('teacher.correction.store', $entry), ['proposed_status' => 'PRESENT', 'reason' => 'Was present'])->assertForbidden();
        $this->assertSame(0, CorrectionRequest::count());
    }

    public function test_teacher_cannot_touch_another_schools_data(): void
    {
        $entry = $this->s['entryB1'];
        $this->actingAs($this->s['teacherA'])->get(route('teacher.correction.create', $entry))->assertForbidden();
        $this->post(route('teacher.correction.store', $entry), ['proposed_status' => 'PRESENT', 'reason' => 'Was present'])->assertForbidden();
        $this->get(route('teacher.entries', ['class_id' => $entry->class_id]))->assertOk()->assertDontSee('Student B1');
        $this->assertSame(0, CorrectionRequest::count());
    }

    public function test_unknown_ids_return_404(): void
    {
        $this->actingAs($this->s['teacherA'])->get(route('teacher.correction.create', 99999))->assertNotFound();
        $this->actingAs($this->s['principalA'])->post(route('principal.approve', 99999))->assertNotFound();
    }

    public function test_principal_cannot_see_or_decide_another_schools_request(): void
    {
        $foreign = $this->pendingRequest($this->s['entryB1']);
        $this->pendingRequest($this->s['entryA1']);

        $this->actingAs($this->s['principalA'])->get(route('principal.queue'))
            ->assertOk()->assertSee('Student A1')->assertDontSee('Student B1');

        $this->post(route('principal.approve', $foreign))->assertForbidden();
        $this->post(route('principal.reject', $foreign))->assertForbidden();

        $this->assertSame('PENDING', $foreign->fresh()->status->value);
        $this->assertSame('ABSENT', $this->s['entryB1']->fresh()->status->value);
        $this->assertSame(0, DecisionAudit::count());
    }

    public function test_teacher_cannot_call_principal_endpoints_and_principal_cannot_call_teacher_endpoints(): void
    {
        $req = $this->pendingRequest($this->s['entryA1']);

        $this->actingAs($this->s['teacherA'])->get(route('principal.queue'))->assertForbidden();
        $this->post(route('principal.approve', $req))->assertForbidden();
        $this->post(route('principal.reject', $req))->assertForbidden();
        $this->assertSame('PENDING', $req->fresh()->status->value);

        $this->actingAs($this->s['principalA'])->get(route('teacher.entries'))->assertForbidden();
    }

    public function test_guests_are_sent_to_login_with_session_expired_message(): void
    {
        $this->get(route('teacher.entries'))->assertRedirect(route('login'))->assertSessionHas('error');
    }
}
