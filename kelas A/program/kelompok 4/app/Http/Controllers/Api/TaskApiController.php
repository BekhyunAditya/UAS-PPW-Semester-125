<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\Request;

class TaskApiController extends Controller
{
    // Mengambil semua data tugas
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $tasks = Task::where('user_id', $userId)->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar tugas berhasil diambil',
            'data' => $tasks
        ], 200);
    }

    // Menambahkan tugas baru
    public function store(Request $request)
    {
        $userId = $request->user()->id;
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'course_name' => 'required|string|max:100',
            'deadline' => 'required|date',
            'estimated_minutes' => 'required|integer|min:1',
            'work_type' => 'required|in:Sprint,Flexible',
            'priority' => 'required|in:Tinggi,Sedang,Rendah',
            'notes' => 'nullable|string',
        ]);


        $validated['remaining_minutes'] = $validated['estimated_minutes'];
        $validated['status'] = 'Belum Terjadwal';
        $task = new Task($validated);
        $task->user_id = $userId;
        $task->save();

        return response()->json([
            'success' => true,
            'message' => 'Tugas berhasil ditambahkan',
            'data' => $task
        ], 201);
    }


    // Mengubah data tugas
    public function update(Request $request, $id)
    {
        $userId = $request->user()->id;
        $task = Task::where('user_id', $userId)->find($id);

        if (!$task) {
            return response()->json([
                'success' => false,
                'message' => 'Tugas tidak ditemukan',
                'data' => null
            ], 404);
        }

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'course_name' => 'sometimes|required|string|max:100',
            'deadline' => 'sometimes|required|date',
            'estimated_minutes' => 'sometimes|required|integer|min:1',
            'remaining_minutes' => 'sometimes|required|integer|min:0',
            'work_type' => 'sometimes|required|in:Sprint,Flexible',
            'priority' => 'sometimes|required|in:Tinggi,Sedang,Rendah',
            'notes' => 'sometimes|nullable|string',
            'status' => 'sometimes|required|in:Belum Terjadwal,Terjadwal,Berisiko,Selesai',
        ]);

        $task->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Tugas berhasil diperbarui',
            'data' => $task
        ], 200);
    }

    // Menghapus data tugas
    public function destroy(Request $request, $id)
    {
        $userId = $request->user()->id;
        $task = Task::where('user_id', $userId)->find($id);

        if (!$task) {
            return response()->json([
                'success' => false,
                'message' => 'Tugas tidak ditemukan',
                'data' => null
            ], 404);
        }

        $task->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tugas berhasil dihapus',
            'data' => null
        ], 200);
    }
}
