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
        $userId = $request->user()->id;

        $sessions = FocusSession::with([
            'task' => fn ($query) => $query->where('user_id', $userId),
            'scheduleBlock' => fn ($query) => $query->where('user_id', $userId),
        ])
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
        $userId = $request->user()->id;
        $validated = $request->validate([
            'task_id' => 'required|integer',
            'schedule_block_id' => 'required|integer',
            'method' => 'required|in:Micro,Klasik,Akademik,JamEfektif,DeskTime,DeepWork',
        ]);

        $task = Task::where('user_id', $userId)->find($validated['task_id']);

        if (!$task) {
            return response()->json([
                'success' => false,
                'message' => 'Task bukan milik pengguna tersebut'
            ], 422);
        }

        $validBlock = ScheduleBlock::where('user_id', $userId)
            ->where('task_id', $task->id)
            ->whereKey($validated['schedule_block_id'])
            ->exists();

        if (!$validBlock) {
            return response()->json([
                'success' => false,
                'message' => 'Schedule Block tidak sesuai'
            ], 422);
        }

        $session = FocusSession::create([
            'user_id' => $userId,
            'task_id' => $validated['task_id'],
            'schedule_block_id' => $validated['schedule_block_id'],
            'started_at' => now(),
            'ended_at' => null,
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
        $userId = $request->user()->id;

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
