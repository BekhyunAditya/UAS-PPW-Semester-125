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
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomManagementTest extends TestCase
{
    use RefreshDatabase;
    private User $admin;
    private User $pj1;
    private User $pj2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-07 10:00:00', 'Asia/Jakarta'));
        $this->admin = User::factory()->admin()->create();
        $this->pj1 = User::factory()->create();
        $this->pj2 = User::factory()->create();
        Subject::create(['subject_code' => 'IF101', 'name' => 'Web']);
        Subject::create(['subject_code' => 'IF102', 'name' => 'Basis Data']);
        Lecturer::create(['lecturer_code' => 'D01', 'name' => 'Dosen 1']);
        Room::create(['room_code' => 'R1', 'type' => 'Ruang Kelas', 'capacity' => 30]);
        Room::create(['room_code' => 'R2', 'type' => 'Ruang Kelas', 'capacity' => 30]);
        Pj::create(['pj_code' => 'PJ1', 'user_id' => $this->pj1->id, 'subject_code' => 'IF101', 'effective_from' => '2026-12-01']);
        Pj::create(['pj_code' => 'PJ2', 'user_id' => $this->pj2->id, 'subject_code' => 'IF102', 'effective_from' => '2026-12-01']);
    }

    private function schedule(array $overrides = []): array
    {
        return array_replace([
            'subject_code' => 'IF101', 'lecturer_code' => 'D01', 'room_code' => 'R1', 'day_of_week' => 5,
            'start_time' => '13:00', 'end_time' => '15:00', 'effective_from' => '2026-12-11', 'effective_to' => '2026-12-18',
        ], $overrides);
    }

    private function free(array $overrides = []): array
    {
        return array_replace(['room_code' => 'R1', 'occurrence_date' => '2026-12-11', 'start_time' => '08:00', 'end_time' => '10:00', 'subject_code' => 'IF101', 'purpose' => 'Kelas pengganti'], $overrides);
    }

    public function test_free_booking_and_overlapping_competitors_use_same_room_rules(): void
    {
        $a = $this->actingAs($this->pj1)->postJson('/api/booking-requests', $this->free())->assertCreated()->json('data.id');
        $this->postJson('/api/booking-requests', $this->free(['start_time' => '09:00', 'end_time' => '11:00']))->assertConflict();
        $this->postJson('/api/booking-requests', $this->free(['subject_code' => 'IF102', 'room_code' => 'R2']))->assertForbidden();
        $b = $this->actingAs($this->pj2)->postJson('/api/booking-requests', $this->free(['subject_code' => 'IF102', 'start_time' => '09:00', 'end_time' => '11:00']))->assertCreated()->json('data.id');
        $this->postJson('/api/booking-requests', $this->free(['subject_code' => 'IF102', 'start_time' => '10:00', 'end_time' => '12:00']))->assertConflict(); // same PJ, intersects b
        $this->getJson('/api/public/occurrences?date=2026-12-11')->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($this->admin)->getJson('/api/calendar?date=2026-12-11')->assertOk()->assertJsonCount(2, 'data');
        $this->patchJson("/api/booking-requests/$a/approve")->assertOk();
        $this->patchJson("/api/booking-requests/$b/approve")->assertConflict();
        $this->assertDatabaseHas('booking_requests', ['id' => $b, 'status' => BookingRequest::STATUS_REJECTED]);
        $this->getJson('/api/public/occurrences?date=2026-12-11')->assertOk()->assertJsonPath('data.0.status', 'RESERVED')->assertJsonCount(1, 'data');
        $c = $this->actingAs($this->pj2)->postJson('/api/booking-requests', $this->free(['subject_code' => 'IF102', 'start_time' => '10:00', 'end_time' => '12:00']))->assertCreated()->json('data.id');
        $this->actingAs($this->admin)->patchJson("/api/booking-requests/$c/approve")->assertOk();
        $this->postJson('/api/academic-schedules', $this->schedule(['start_time' => '08:30', 'end_time' => '09:30']))->assertConflict();
        $this->assertSame(2, BookingRequest::where('status', 'APPROVED')->count());
        $this->assertGreaterThan(0, AuditLog::where('object_type', 'BookingRequest')->count());
    }

    public function test_regular_schedule_cancellation_preserves_history_and_frees_future(): void
    {
        $id = $this->actingAs($this->admin)->postJson('/api/academic-schedules', $this->schedule())->assertCreated()->json('data.id');
        $this->postJson('/api/academic-schedules', $this->schedule())->assertConflict();
        [$first, $second] = AcademicSchedule::findOrFail($id)->occurrences()->orderBy('occurrence_date')->get()->all();
        $this->actingAs($this->pj1)->patchJson("/api/occurrences/{$second->id}/confirm")->assertOk();
        $this->actingAs($this->admin)->patchJson("/api/academic-schedules/$id/cancel", ['reason' => 'Salah ruangan'])->assertConflict();
        $this->actingAs($this->pj1)->patchJson("/api/occurrences/{$second->id}/release")->assertOk();
        $this->patchJson("/api/academic-schedules/$id/cancel", ['reason' => 'Salah ruangan'])->assertForbidden();
        $this->travelTo(CarbonImmutable::parse('2026-12-12 10:00:00', 'Asia/Jakarta'));
        $this->actingAs($this->admin)->getJson("/api/academic-schedules/$id/cancellation")->assertOk()->assertJsonPath('data.future', 1);
        $this->patchJson("/api/academic-schedules/$id/cancel", ['reason' => 'Salah ruangan'])->assertOk();
        $this->assertNotSame(ScheduleOccurrence::STATUS_CANCELLED, $first->fresh()->status);
        $this->assertSame(ScheduleOccurrence::STATUS_CANCELLED, $second->fresh()->status);
        $this->assertSame(2, AcademicSchedule::findOrFail($id)->occurrences()->count());
        $this->getJson('/api/public/occurrences?date=2026-12-18')->assertOk()->assertJsonCount(0, 'data');
        $this->postJson('/api/academic-schedules', $this->schedule(['effective_from' => '2026-12-18']))->assertCreated();
    }

    public function test_cancellation_blocks_pending_bookings_and_expired_buttons_are_hidden_by_flags(): void
    {
        $id = $this->actingAs($this->admin)->postJson('/api/academic-schedules', $this->schedule())->assertCreated()->json('data.id');
        $first = AcademicSchedule::findOrFail($id)->occurrences()->orderBy('occurrence_date')->first();
        $this->travelTo(CarbonImmutable::parse('2026-12-11 08:00:00', 'Asia/Jakarta'));
        $this->actingAs($this->pj1)->getJson('/api/occurrences?date=2026-12-11')->assertOk()->assertJsonPath('data.0.status', 'AVAILABLE')->assertJsonPath('data.0.can_release', false)->assertJsonPath('data.0.can_confirm', false);
        $this->patchJson("/api/occurrences/{$first->id}/release")->assertConflict();
        $this->actingAs($this->pj2)->postJson('/api/booking-requests', ['occurrence_id' => $first->id, 'subject_code' => 'IF102', 'purpose' => 'Kelas pengganti'])->assertCreated();
        $this->actingAs($this->admin)->patchJson("/api/academic-schedules/$id/cancel", ['reason' => 'Salah input'])->assertConflict();
        $this->getJson('/api/audit-logs')->assertOk();
        $this->actingAs($this->pj1)->getJson('/api/audit-logs')->assertForbidden();
    }

    public function test_free_booking_rejects_regular_slots_and_invalid_times(): void
    {
        $this->actingAs($this->admin)->postJson('/api/academic-schedules', $this->schedule())->assertCreated();
        $this->actingAs($this->pj1)->postJson('/api/booking-requests', $this->free(['start_time' => '12:00', 'end_time' => '14:00']))->assertConflict();
        $this->postJson('/api/booking-requests', $this->free(['start_time' => '11:00', 'end_time' => '10:00']))->assertUnprocessable();
        $this->postJson('/api/booking-requests', $this->free(['occurrence_date' => '2026-12-07', 'start_time' => '08:00', 'end_time' => '09:00']))->assertConflict();
        $this->assertSame(0, BookingRequest::count());
    }

    public function test_independent_slots_follow_lifecycle_and_cancelled_schedules_stay_cancelled(): void
    {
        $schedule = $this->actingAs($this->admin)->postJson('/api/academic-schedules', $this->schedule())->assertCreated()->json('data.id');
        $original = AcademicSchedule::findOrFail($schedule)->occurrences()->firstOrFail();
        $this->patchJson("/api/academic-schedules/$schedule/cancel", ['reason' => 'Kesalahan input'])->assertOk();
        $id = $this->actingAs($this->pj1)->postJson('/api/booking-requests', $this->free(['start_time' => '13:00', 'end_time' => '15:00']))->assertCreated()->json('data.id');
        $slot = BookingRequest::findOrFail($id)->occurrence;
        $this->getJson('/api/public/occurrences/'.$slot->id)->assertNotFound();
        $this->patchJson('/api/occurrences/'.$slot->id.'/confirm')->assertForbidden();
        $this->actingAs($this->admin)->patchJson("/api/booking-requests/$id/approve")->assertOk();
        $this->getJson('/api/public/occurrences/'.$slot->id)->assertOk()->assertJsonPath('data.original_subject_code', null)->assertJsonPath('data.subject_code', 'IF101');
        $this->travelTo(CarbonImmutable::parse('2026-12-11 13:00:00', 'Asia/Jakarta'));
        $this->getJson('/api/public/occurrences?date=2026-12-11&status=IN_PROGRESS')->assertJsonCount(1, 'data');
        $this->artisan('occurrences:sync-status')->assertSuccessful();
        $this->assertSame('IN_PROGRESS', $slot->fresh()->status);
        $this->travelTo(CarbonImmutable::parse('2026-12-11 15:00:00', 'Asia/Jakarta'));
        $this->artisan('occurrences:sync-status')->assertSuccessful();
        $this->assertSame('COMPLETED', $slot->fresh()->status);
        $this->assertSame('CANCELLED', $original->fresh()->status);
        $this->getJson('/api/occurrences?date=2026-12-11&status=CANCELLED')->assertJsonCount(1, 'data');
        $this->getJson('/api/public/occurrences?date=2026-12-11&status=COMPLETED')->assertJsonCount(1, 'data');
    }

    public function test_cancelled_independent_request_is_private_and_does_not_block_new_schedule(): void
    {
        $id = $this->actingAs($this->pj1)->postJson('/api/booking-requests', $this->free())->assertCreated()->json('data.id');
        $this->actingAs($this->pj2)->patchJson("/api/booking-requests/$id/cancel")->assertForbidden();
        $this->actingAs($this->pj1)->patchJson("/api/booking-requests/$id/cancel")->assertOk()->assertJsonPath('data.status', 'CANCELLED');
        $this->getJson('/api/public/occurrences?date=2026-12-11')->assertJsonCount(0, 'data');
        $this->actingAs($this->admin)->postJson('/api/academic-schedules', $this->schedule(['start_time' => '08:00', 'end_time' => '10:00']))->assertCreated();
        $this->patchJson("/api/booking-requests/$id/approve")->assertConflict();
    }

    public function test_password_safe_admin_seeder_preserves_existing_account(): void
    {
        $user = User::create(['email' => 'admin@matra.test', 'name' => 'Admin', 'role' => User::ROLE_ADMIN, 'password' => 'ChangedPassword123']);
        $before = $user->password;
        $this->seed(\Database\Seeders\AdminSeeder::class);
        $this->assertSame($before, $user->fresh()->password);
    }
}
