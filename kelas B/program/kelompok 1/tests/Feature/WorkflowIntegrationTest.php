<?php

namespace Tests\Feature;

use App\Models\AcademicSchedule;
use App\Models\BookingRequest;
use App\Models\Lecturer;
use App\Models\Pj;
use App\Models\Room;
use App\Models\Subject;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-14 10:00:00', 'Asia/Jakarta'));
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $borrower = User::factory()->create();
        foreach (['OWN' => $owner, 'OTHER' => $borrower] as $code => $user) {
            Subject::create(['subject_code' => $code, 'name' => 'Mata kuliah '.$code]);
            Pj::create(['pj_code' => $code, 'user_id' => $user->id, 'subject_code' => $code, 'effective_from' => '2026-12-01']);
        }
        Lecturer::create(['lecturer_code' => 'DOS', 'name' => 'Dosen Uji']);
        Room::create(['room_code' => 'LAB', 'type' => 'Lab Komputer', 'capacity' => 30]);
        $payload = [
            'subject_code' => 'OWN', 'lecturer_code' => 'DOS', 'room_code' => 'LAB', 'day_of_week' => 2,
            'start_time' => '13:00', 'end_time' => '15:30', 'effective_from' => '2026-12-15', 'effective_to' => '2026-12-22',
        ];
        $id = $this->actingAs($admin)->postJson('/api/academic-schedules', $payload)
            ->assertCreated()->assertJsonPath('data.occurrences_count', 2)
            ->assertJsonPath('data.effective_from', '2026-12-15')->json('data.id');
        $slot = AcademicSchedule::findOrFail($id)->occurrences()->orderBy('occurrence_date')->firstOrFail();

        return compact('admin', 'owner', 'borrower', 'payload', 'slot');
    }

    public function test_recurring_schedules_and_private_occurrences_follow_assignment_and_deadline(): void
    {
        extract($this->fixture());
        $this->postJson('/api/academic-schedules', $payload)->assertConflict();
        $this->getJson('/api/academic-schedules')->assertOk()->assertJsonPath('data.0.subject_name', 'Mata kuliah OWN');
        $this->assertSame('2026-12-14 23:59:59', $slot->confirmation_deadline->format('Y-m-d H:i:s'));
        $this->actingAs($borrower)->getJson('/api/occurrences?date=2026-12-15')->assertJsonCount(0, 'data');
        $this->patchJson('/api/occurrences/'.$slot->id.'/release')->assertForbidden();
        $this->actingAs($owner)->getJson('/api/occurrences?date=2026-12-15')->assertOk()
            ->assertJsonPath('data.0.can_confirm', true)->assertJsonPath('data.0.can_release', true);
        $this->patchJson('/api/occurrences/'.$slot->id.'/confirm')->assertOk();
        $this->getJson('/api/occurrences?date=2026-12-15&status=CONFIRMED')->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.can_confirm', false)->assertJsonPath('data.0.can_release', true);
        $this->travelTo(CarbonImmutable::parse('2026-12-15 12:59:59', 'Asia/Jakarta'));
        $this->patchJson('/api/occurrences/'.$slot->id.'/release')->assertOk()->assertJsonPath('data.status', 'AVAILABLE');
        $this->getJson('/api/occurrences?date=2026-12-15')->assertJsonPath('data.0.can_release', false);
        $this->travelTo(CarbonImmutable::parse('2026-12-15 13:00:00', 'Asia/Jakarta'));
        $this->patchJson('/api/occurrences/'.$slot->id.'/release')->assertConflict();
    }

    public function test_effective_time_statuses_match_filters_and_scheduler(): void
    {
        extract($this->fixture());
        $this->travelTo(CarbonImmutable::parse('2026-12-15 00:00:00', 'Asia/Jakarta'));
        $this->actingAs($owner)->patchJson('/api/occurrences/'.$slot->id.'/confirm')->assertConflict();
        $this->getJson('/api/occurrences?date=2026-12-15&status=AVAILABLE')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.bookable', true);
        $this->artisan('occurrences:sync-status')->assertSuccessful();
        $this->assertDatabaseHas('schedule_occurrences', ['id' => $slot->id, 'status' => 'AVAILABLE']);
        $slot->update(['status' => 'CONFIRMED']);
        $this->travelTo(CarbonImmutable::parse('2026-12-15 13:00:00', 'Asia/Jakarta'));
        $this->getJson('/api/occurrences?date=2026-12-15&status=IN_PROGRESS')->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.can_release', false)->assertJsonPath('data.0.bookable', false);
        $this->artisan('occurrences:sync-status')->assertSuccessful();
        $this->assertDatabaseHas('schedule_occurrences', ['id' => $slot->id, 'status' => 'IN_PROGRESS']);
        $this->travelTo(CarbonImmutable::parse('2026-12-15 15:30:00', 'Asia/Jakarta'));
        $this->getJson('/api/occurrences?date=2026-12-15&status=COMPLETED')->assertJsonCount(1, 'data');
        $this->artisan('occurrences:sync-status')->assertSuccessful();
        $this->assertDatabaseHas('schedule_occurrences', ['id' => $slot->id, 'status' => 'COMPLETED']);
        $this->getJson('/api/occurrences?from=invalid&to=2026-12-15')->assertUnprocessable();
        $this->getJson('/api/occurrences?from=2026-12-01&to=2027-01-31')->assertUnprocessable();
        $this->getJson('/api/occurrences?start_time=12:00')->assertUnprocessable();
    }

    public function test_booking_review_is_scoped_and_competitors_are_rejected_with_public_data_sanitized(): void
    {
        extract($this->fixture());
        $this->actingAs($owner)->patchJson('/api/occurrences/'.$slot->id.'/release')->assertOk();
        $payload = ['occurrence_id' => $slot->id, 'subject_code' => 'OWN', 'purpose' => 'Kelas pengganti pemilik'];
        $competitor = $this->postJson('/api/booking-requests', $payload)->assertCreated()->json('data.id');
        $this->postJson('/api/booking-requests', $payload)->assertConflict();
        $this->actingAs($borrower)->postJson('/api/booking-requests', $payload)->assertForbidden();
        $payload['subject_code'] = 'OTHER';
        $winner = $this->postJson('/api/booking-requests', $payload)->assertCreated()->json('data.id');
        $this->getJson('/api/booking-requests/'.$competitor)->assertForbidden();
        $this->getJson('/api/booking-requests?status=PENDING')->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.occurrence.room_code', 'LAB')->assertJsonMissingPath('data.0.requester');
        $this->actingAs($admin)->getJson('/api/booking-requests?status=PENDING&date=2026-12-15')->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.requester.name', $owner->name)->assertJsonMissingPath('data.0.requester.email');
        $this->patchJson('/api/booking-requests/'.$winner.'/approve')->assertOk()->assertJsonPath('data.status', 'APPROVED');
        $this->assertDatabaseHas('booking_requests', ['id' => $competitor, 'status' => 'REJECTED']);
        $this->assertSame(1, BookingRequest::where('occurrence_id', $slot->id)->where('status', 'APPROVED')->count());
        $this->patchJson('/api/booking-requests/'.$competitor.'/approve')->assertConflict();
        $this->postJson('/api/logout')->assertNoContent();
        $this->getJson('/api/public/occurrences/'.$slot->id)->assertOk()
            ->assertJsonPath('data.subject_code', 'OTHER')->assertJsonPath('data.original_subject_code', 'OWN')
            ->assertJsonPath('data.status', 'RESERVED')->assertJsonPath('data.end_time', '15:30:00')
            ->assertJsonMissingPath('data.requester')->assertJsonMissingPath('data.purpose')->assertJsonMissingPath('data.confirmation_deadline');
        $this->getJson('/api/public/rooms/LAB')->assertOk()->assertJsonPath('data.capacity', 30);
        $this->getJson('/api/public/occurrences?date=2026-12-15&bookable=1')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/public/occurrences?date=2026-12-15&start_time=15:30&end_time=16:00')->assertJsonCount(0, 'data');
        $this->getJson('/api/public/occurrences?date=2026-12-15&start_time=15:29&end_time=16:00')->assertJsonCount(1, 'data');
    }

    public function test_rejection_keeps_slot_available_and_dashboard_counts_come_from_all_records(): void
    {
        extract($this->fixture());
        $this->actingAs($owner)->patchJson('/api/occurrences/'.$slot->id.'/release')->assertOk();
        $this->actingAs($borrower);
        $id = $this->postJson('/api/booking-requests', ['occurrence_id' => $slot->id, 'subject_code' => 'OTHER', 'purpose' => 'Uji penolakan'])->assertCreated()->json('data.id');
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('data.total_bookings', 1)->assertJsonPath('data.pending_bookings', 1);
        $this->actingAs($admin)->getJson('/api/dashboard')->assertOk()->assertJsonPath('data.pending_bookings', 1)->assertJsonPath('data.schedules_count', 1);
        $this->patchJson('/api/booking-requests/'.$id.'/reject', [])->assertUnprocessable();
        $this->patchJson('/api/booking-requests/'.$id.'/reject', ['rejection_reason' => 'Kebutuhan tidak sesuai'])->assertOk();
        $this->assertDatabaseHas('schedule_occurrences', ['id' => $slot->id, 'status' => 'AVAILABLE']);
        $this->getJson('/api/dashboard')->assertJsonPath('data.pending_bookings', 0);
        $this->actingAs($borrower)->getJson('/api/booking-requests/'.$id)->assertOk()->assertJsonPath('data.rejection_reason', 'Kebutuhan tidak sesuai');
        $this->travelTo(CarbonImmutable::parse('2026-12-15 13:00:00', 'Asia/Jakarta'));
        $this->postJson('/api/booking-requests', ['occurrence_id' => $slot->id, 'subject_code' => 'OTHER', 'purpose' => 'Terlambat'])->assertConflict();
        $this->getJson('/api/public/occurrences?date=2026-12-15&bookable=1')->assertJsonCount(0, 'data');
    }

    public function test_pending_booking_cannot_be_approved_at_start_and_assignment_period_is_enforced(): void
    {
        extract($this->fixture());
        Pj::where('pj_code', 'OWN')->update(['effective_to' => '2026-12-14']);
        $this->actingAs($owner)->getJson('/api/occurrences?date=2026-12-15')->assertOk()->assertJsonCount(0, 'data');
        $this->patchJson('/api/occurrences/'.$slot->id.'/confirm')->assertForbidden();
        Pj::where('pj_code', 'OWN')->update(['effective_to' => '2026-12-15']);
        $this->travelTo(CarbonImmutable::parse('2026-12-14 23:59:59', 'Asia/Jakarta'));
        $this->patchJson('/api/occurrences/'.$slot->id.'/confirm')->assertOk();
        $this->patchJson('/api/occurrences/'.$slot->id.'/release')->assertOk();
        $this->actingAs($borrower);
        $booking = $this->postJson('/api/booking-requests', ['occurrence_id' => $slot->id, 'subject_code' => 'OTHER', 'purpose' => 'Keputusan terlambat'])->assertCreated()->json('data.id');
        $this->travelTo(CarbonImmutable::parse('2026-12-15 13:00:00', 'Asia/Jakarta'));
        $this->actingAs($admin)->getJson('/api/booking-requests/'.$booking)->assertOk()
            ->assertJsonPath('data.can_approve', false)->assertJsonPath('data.can_reject', true);
        $this->patchJson('/api/booking-requests/'.$booking.'/approve')->assertConflict();
        $this->assertDatabaseHas('booking_requests', ['id' => $booking, 'status' => 'PENDING']);
        $this->getJson('/api/public/occurrences/'.$slot->id)->assertJsonPath('data.bookable', false);
    }
}
