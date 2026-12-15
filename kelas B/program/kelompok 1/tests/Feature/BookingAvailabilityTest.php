<?php

namespace Tests\Feature;

use App\Models\AcademicSchedule;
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

class BookingAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_pj_can_book_a_released_occurrence_before_its_date(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-07 10:00:00', 'Asia/Jakarta'));

        $admin = User::factory()->admin()->create();
        $originalPj = User::factory()->create();
        $replacementPj = User::factory()->create();
        Subject::create(['subject_code' => 'IF101', 'name' => 'Pemrograman Web']);
        Subject::create(['subject_code' => 'IF102', 'name' => 'Basis Data']);
        Lecturer::create(['lecturer_code' => 'DOS01', 'name' => 'Dosen Demo']);
        Room::create(['room_code' => 'LAB01', 'type' => 'Lab Komputer', 'capacity' => 30]);
        Pj::create([
            'pj_code' => 'PJ01',
            'user_id' => $originalPj->id,
            'subject_code' => 'IF101',
            'effective_from' => '2026-12-01',
        ]);
        Pj::create([
            'pj_code' => 'PJ02',
            'user_id' => $replacementPj->id,
            'subject_code' => 'IF102',
            'effective_from' => '2026-12-01',
        ]);

        $scheduleId = $this->actingAs($admin)->postJson('/api/academic-schedules', [
            'subject_code' => 'IF101',
            'lecturer_code' => 'DOS01',
            'room_code' => 'LAB01',
            'day_of_week' => 5,
            'start_time' => '13:00',
            'end_time' => '15:30',
            'effective_from' => '2026-12-11',
            'effective_to' => '2026-12-18',
        ])->assertCreated()->json('data.id');
        [$friday, $nextFriday] = AcademicSchedule::findOrFail($scheduleId)
            ->occurrences()->orderBy('occurrence_date')->get()->all();

        $booking = [
            'occurrence_id' => $friday->id,
            'subject_code' => 'IF102',
            'purpose' => 'Kelas pengganti',
        ];
        $this->actingAs($replacementPj)->postJson('/api/booking-requests', $booking)->assertConflict();
        $this->patchJson("/api/occurrences/{$friday->id}/release")->assertForbidden();

        $this->actingAs($originalPj)->patchJson("/api/occurrences/{$friday->id}/confirm")->assertOk();
        $this->patchJson("/api/occurrences/{$friday->id}/release")
            ->assertOk()
            ->assertJsonPath('data.status', ScheduleOccurrence::STATUS_AVAILABLE);

        $this->getJson('/api/public/occurrences?date=2026-12-11')
            ->assertOk()
            ->assertJsonPath('data.0.bookable', true);

        $bookingId = $this->actingAs($replacementPj)->postJson('/api/booking-requests', $booking)
            ->assertCreated()
            ->json('data.id');
        $this->actingAs($admin)->patchJson("/api/booking-requests/{$bookingId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', BookingRequest::STATUS_APPROVED);

        $this->getJson('/api/public/occurrences?date=2026-12-11')
            ->assertOk()
            ->assertJsonPath('data.0.status', ScheduleOccurrence::STATUS_RESERVED)
            ->assertJsonPath('data.0.bookable', false)
            ->assertJsonPath('data.0.end_time', '15:30:00');

        $this->travelTo(CarbonImmutable::parse('2026-12-18 12:59:59', 'Asia/Jakarta'));
        $this->getJson('/api/public/occurrences?date=2026-12-18')
            ->assertOk()
            ->assertJsonPath('data.0.status', ScheduleOccurrence::STATUS_AVAILABLE)
            ->assertJsonPath('data.0.bookable', true);

        $this->travelTo(CarbonImmutable::parse('2026-12-18 13:00:00', 'Asia/Jakarta'));
        $this->actingAs($replacementPj)
            ->postJson('/api/booking-requests', array_replace($booking, ['occurrence_id' => $nextFriday->id]))
            ->assertConflict();
    }
}
