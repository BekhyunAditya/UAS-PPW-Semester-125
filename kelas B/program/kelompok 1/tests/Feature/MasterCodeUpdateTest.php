<?php

namespace Tests\Feature;

use App\Models\AcademicSchedule;
use App\Models\AuditLog;
use App\Models\BookingRequest;
use App\Models\Lecturer;
use App\Models\Pj;
use App\Models\Room;
use App\Models\ScheduleOccurrence;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class MasterCodeUpdateTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pj;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->pj = User::factory()->create();
    }

    public function test_admin_can_update_unreferenced_master_codes_and_keep_same_or_omitted_code(): void
    {
        Subject::create(['subject_code' => 'MK-01', 'name' => 'Aljabar']);
        Lecturer::create(['lecturer_code' => 'DSN-01', 'name' => 'Dr. Satu']);
        Room::create(['room_code' => 'LAB-01', 'type' => 'Lab Komputer', 'capacity' => 25]);

        $this->actingAs($this->admin)
            ->patchJson('/api/subjects/MK-01', ['subject_code' => 'MK-01A', 'name' => 'Aljabar Linear'])
            ->assertOk()
            ->assertJsonPath('data.subject_code', 'MK-01A')
            ->assertJsonPath('data.name', 'Aljabar Linear');

        $this->patchJson('/api/subjects/MK-01A', ['name' => 'Aljabar Linear Lanjut'])
            ->assertOk()
            ->assertJsonPath('data.subject_code', 'MK-01A');

        $this->patchJson('/api/subjects/MK-01A', ['subject_code' => 'MK-01A', 'name' => 'Aljabar Tetap'])
            ->assertOk()
            ->assertJsonPath('data.subject_code', 'MK-01A');

        $this->patchJson('/api/lecturers/DSN-01', ['lecturer_code' => 'DSN-01B', 'name' => 'Prof. Satu'])
            ->assertOk()
            ->assertJsonPath('data.lecturer_code', 'DSN-01B');

        $this->patchJson('/api/rooms/LAB-01', ['room_code' => 'LAB-01C', 'capacity' => 30])
            ->assertOk()
            ->assertJsonPath('data.room_code', 'LAB-01C')
            ->assertJsonPath('data.capacity', 30);

        $this->assertDatabaseMissing('subjects', ['subject_code' => 'MK-01']);
        $this->assertDatabaseHas('subjects', ['subject_code' => 'MK-01A']);
        $this->assertDatabaseHas('lecturers', ['lecturer_code' => 'DSN-01B']);
        $this->assertDatabaseHas('rooms', ['room_code' => 'LAB-01C']);
    }

    public function test_updating_referenced_master_codes_cascades_cleanly_and_audits_old_and_new_code(): void
    {
        Subject::create(['subject_code' => 'CS-101', 'name' => 'Basis Data']);
        Lecturer::create(['lecturer_code' => 'DSN-10', 'name' => 'Dr. Budi']);
        Room::create(['room_code' => 'SIM-01', 'type' => 'Lab Komputer', 'capacity' => 30, 'facilities' => ['AC', 'Wi-Fi']]);

        $pjRow = Pj::create([
            'pj_code' => 'PJ-10',
            'user_id' => $this->pj->id,
            'subject_code' => 'CS-101',
            'effective_from' => '2026-12-01',
        ]);

        $schedule = AcademicSchedule::create([
            'subject_code' => 'CS-101',
            'lecturer_code' => 'DSN-10',
            'room_code' => 'SIM-01',
            'day_of_week' => 2,
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'effective_from' => '2026-12-01',
            'effective_to' => '2026-12-31',
        ]);

        $occ = ScheduleOccurrence::create([
            'academic_schedule_id' => $schedule->id,
            'room_code' => 'SIM-01',
            'occurrence_date' => '2026-12-22',
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'confirmation_deadline' => '2026-12-21 23:59:59',
            'status' => ScheduleOccurrence::STATUS_AVAILABLE,
        ]);

        $booking = BookingRequest::create([
            'occurrence_id' => $occ->id,
            'subject_code' => 'CS-101',
            'requested_by' => $this->pj->id,
            'purpose' => 'Kelas pengganti uji cascade',
            'status' => BookingRequest::STATUS_PENDING,
        ]);

        $this->actingAs($this->admin)
            ->patchJson('/api/subjects/CS-101', ['subject_code' => 'CS-201', 'name' => 'Basis Data Lanjut'])
            ->assertOk()
            ->assertJsonPath('data.subject_code', 'CS-201');

        $this->patchJson('/api/lecturers/DSN-10', ['lecturer_code' => 'DSN-20'])
            ->assertOk()
            ->assertJsonPath('data.lecturer_code', 'DSN-20');

        $this->patchJson('/api/rooms/SIM-01', ['room_code' => 'SIM-99', 'capacity' => 36])
            ->assertOk()
            ->assertJsonPath('data.room_code', 'SIM-99');

        // Counts and statuses remain intact; all child FKs updated automatically
        $this->assertSame(1, Subject::count());
        $this->assertSame(1, Lecturer::count());
        $this->assertSame(1, Room::count());
        $this->assertSame(1, Pj::count());
        $this->assertSame(1, AcademicSchedule::count());
        $this->assertSame(1, ScheduleOccurrence::count());
        $this->assertSame(1, BookingRequest::count());

        $this->assertSame('CS-201', $pjRow->fresh()->subject_code);
        $this->assertSame('CS-201', $schedule->fresh()->subject_code);
        $this->assertSame('DSN-20', $schedule->fresh()->lecturer_code);
        $this->assertSame('SIM-99', $schedule->fresh()->room_code);
        $this->assertSame('SIM-99', $occ->fresh()->room_code);
        $this->assertSame('CS-201', $booking->fresh()->subject_code);
        $this->assertSame(BookingRequest::STATUS_PENDING, $booking->fresh()->status);

        // Audit logs capture old and new codes
        $subjectAudit = AuditLog::where('object_type', 'Subject')->where('object_id', 'CS-201')->latest('id')->first();
        $this->assertNotNull($subjectAudit);
        $this->assertSame('CS-101', $subjectAudit->before['subject_code'] ?? null);
        $this->assertSame('CS-201', $subjectAudit->after['subject_code'] ?? null);

        $roomAudit = AuditLog::where('object_type', 'Room')->where('object_id', 'SIM-99')->latest('id')->first();
        $this->assertNotNull($roomAudit);
        $this->assertSame('SIM-01', $roomAudit->before['room_code'] ?? null);
        $this->assertSame('SIM-99', $roomAudit->after['room_code'] ?? null);
    }

    public function test_duplicate_invalid_format_unauthorized_and_pj_code_rejection(): void
    {
        Subject::create(['subject_code' => 'S1', 'name' => 'Satu']);
        Subject::create(['subject_code' => 'S2', 'name' => 'Dua']);
        Lecturer::create(['lecturer_code' => 'L1', 'name' => 'Dosen 1']);
        Room::create(['room_code' => 'R1', 'type' => 'Ruang Kelas', 'capacity' => 20]);
        Pj::create(['pj_code' => 'PJ1', 'user_id' => $this->pj->id, 'subject_code' => 'S1', 'effective_from' => '2026-12-01']);

        // Guest & PJ cannot edit codes
        $this->patchJson('/api/subjects/S1', ['subject_code' => 'S9'])->assertUnauthorized();
        $this->actingAs($this->pj)->patchJson('/api/subjects/S1', ['subject_code' => 'S9'])->assertForbidden();
        $this->actingAs($this->pj)->patchJson('/api/lecturers/L1', ['lecturer_code' => 'L9'])->assertForbidden();
        $this->actingAs($this->pj)->patchJson('/api/rooms/R1', ['room_code' => 'R9'])->assertForbidden();

        // Duplicate code rejected
        $this->actingAs($this->admin)
            ->patchJson('/api/subjects/S1', ['subject_code' => 'S2'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('subject_code');

        // Invalid format rejected
        $this->patchJson('/api/subjects/S1', ['subject_code' => 'S 1!'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('subject_code');
        $this->patchJson('/api/lecturers/L1', ['lecturer_code' => 'L 1/2'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lecturer_code');
        $this->patchJson('/api/rooms/R1', ['room_code' => 'R 1@'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('room_code');

        // pj_code remains immutable
        $this->patchJson('/api/pjs/PJ1', ['pj_code' => 'PJ2'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('pj_code');
    }

    public function test_referenced_code_update_is_safely_blocked_before_cascade_migration(): void
    {
        // Roll back only the ON UPDATE CASCADE migration to simulate the live schema before migration
        Artisan::call('migrate:rollback', ['--step' => 1]);

        Subject::create(['subject_code' => 'PRE-01', 'name' => 'Pra Migrasi']);
        Pj::create(['pj_code' => 'PJ-PRE', 'user_id' => $this->pj->id, 'subject_code' => 'PRE-01', 'effective_from' => '2026-12-01']);

        // Changing a referenced code without ON UPDATE CASCADE is safely rejected with 409
        $this->actingAs($this->admin)
            ->patchJson('/api/subjects/PRE-01', ['subject_code' => 'PRE-02', 'name' => 'Baru'])
            ->assertConflict();

        // Data remains untouched
        $this->assertDatabaseHas('subjects', ['subject_code' => 'PRE-01', 'name' => 'Pra Migrasi']);
        $this->assertDatabaseHas('pj', ['pj_code' => 'PJ-PRE', 'subject_code' => 'PRE-01']);

        // Updating name without changing code still works safely before migration
        $this->patchJson('/api/subjects/PRE-01', ['name' => 'Nama Diperbarui'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Nama Diperbarui');
    }
}
