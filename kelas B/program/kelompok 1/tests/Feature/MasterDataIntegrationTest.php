<?php

namespace Tests\Feature;

use App\Models\Pj;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_assign_a_pj_and_referenced_data_is_protected(): void
    {
        $admin = User::factory()->admin()->create();
        $pj = User::factory()->create();
        $subject = ['subject_code' => 'IF101', 'name' => 'Pemrograman Web'];
        $this->actingAs($pj)->postJson('/api/subjects', $subject)->assertForbidden();
        $this->actingAs($admin)->postJson('/api/subjects', $subject)->assertCreated();
        $assignment = [
            'pj_code' => 'PJ01', 'user_id' => $pj->id, 'subject_code' => 'IF101',
            'effective_from' => '2026-12-01', 'effective_to' => null,
        ];
        $this->postJson('/api/pjs', array_replace($assignment, ['user_id' => $admin->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('user_id');
        $this->postJson('/api/pjs', $assignment)->assertCreated()
            ->assertJsonPath('data.effective_from', '2026-12-01')
            ->assertJsonPath('data.effective_to', null);
        $this->getJson('/api/pjs')->assertOk()
            ->assertJsonPath('data.0.user.name', $pj->name)
            ->assertJsonPath('data.0.subject.name', 'Pemrograman Web')
            ->assertJsonPath('data.0.effective_from', '2026-12-01')
            ->assertJsonMissingPath('data.0.user.email')
            ->assertJsonMissingPath('data.0.user.password');
        $this->patchJson('/api/pjs/PJ01', ['effective_to' => '2026-11-01'])
            ->assertUnprocessable()->assertJsonValidationErrors('effective_to');
        $this->deleteJson('/api/subjects/IF101')->assertConflict();
        $this->deleteJson('/api/users/'.$pj->id)->assertConflict();
        $this->patchJson('/api/pjs/PJ01', ['effective_to' => '2026-12-31'])->assertOk();
        $this->deleteJson('/api/pjs/PJ01')->assertNoContent();
        $this->deleteJson('/api/subjects/IF101')->assertNoContent();
        $this->deleteJson('/api/users/'.$pj->id)->assertNoContent();
    }

    public function test_pj_can_only_read_their_own_assignments_with_subject_names(): void
    {
        $pj = User::factory()->create();
        $other = User::factory()->create();
        Subject::create(['subject_code' => 'IF101', 'name' => 'Pemrograman Web']);
        foreach (['PJ01' => $pj, 'PJ02' => $other] as $code => $user) {
            Pj::create([
                'pj_code' => $code, 'user_id' => $user->id, 'subject_code' => 'IF101',
                'effective_from' => '2026-12-01',
            ]);
        }
        $this->getJson('/api/my-assignments')->assertUnauthorized();
        $this->actingAs($pj)->getJson('/api/my-assignments?user_id='.$other->id)
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.pj_code', 'PJ01')
            ->assertJsonPath('data.0.subject.name', 'Pemrograman Web')
            ->assertJsonMissingPath('data.0.user');
        $this->getJson('/api/pjs')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())
            ->getJson('/api/my-assignments')->assertForbidden();
    }
}
