<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FocusSession;
use App\Models\ScheduleBlock;
use App\Models\Task;
use Illuminate\Http\Request;

class FocusSessionApiController extends Controller
{
    // Mengambil daftar Focus Sessions
    public function index(Request $request)
    {
        $userId = $request->query('user_id', 1);

        $sessions = FocusSession::with(['task', 'scheduleBlock'])
            ->where('user_id', $userId)
            ->orderByDesc('started_at')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Focus Sessions berhasil diambil',
            'data' => $sessions
        ]);
    }

    // Memulai Focus Session
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'task_id' => 'required|exists:tasks,id',
            'schedule_block_id' => 'nullable|exists:schedule_blocks,id',
            'method' => 'required|in:Micro,Klasik,Akademik,JamEfektif,DeskTime,DeepWork',
        ]);

        $task = Task::findOrFail($validated['task_id']);

        if ($task->user_id != $validated['user_id']) {
            return response()->json([
                'success' => false,
                'message' => 'Task bukan milik pengguna tersebut'
            ], 422);
        }

        if (!empty($validated['schedule_block_id'])) {
            $block = ScheduleBlock::findOrFail(
                $validated['schedule_block_id']
            );

            if (
                $block->user_id != $validated['user_id'] ||
                $block->task_id != $validated['task_id']
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Schedule Block tidak sesuai'
                ], 422);
            }
        }

        $session = FocusSession::create([
            'user_id' => $validated['user_id'],
            'task_id' => $validated['task_id'],
            'schedule_block_id' => $validated['schedule_block_id'] ?? null,
            'started_at' => now(),
            'ended_at' => now()->addMinutes($task->estimated_duration),
            'method' => $validated['method'],
            'session_status' => 'SedangBerlangsung',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Focus Session berhasil dimulai',
            'data' => $session
        ], 201);
    }

    // Mengakhiri Focus Session
    public function finish(Request $request, $id)
    {
        $userId = $request->input('user_id', 1);

        $session = FocusSession::where('user_id', $userId)
            ->findOrFail($id);

        if ($session->session_status !== 'SedangBerlangsung') {
            return response()->json([
                'success' => false,
                'message' => 'Focus Session tidak sedang berlangsung'
            ], 422);
        }

        $session->ended_at = now();
        $session->session_status = 'Selesai';
        $session->save();

        return response()->json([
            'success' => true,
            'message' => 'Focus Session berhasil diselesaikan',
            'data' => $session
        ]);
    }
}
