<?php

namespace App\Http\Controllers;

use App\Models\Lecturer;
use App\Support\MasterCodeUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LecturerController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'lecturer_code' => [
                'required',
                'alpha_dash:ascii',
                'max:255',
                Rule::unique('lecturers', 'lecturer_code'),
            ],
            'name' => ['required', 'string', 'max:255'],
        ]);

        $lecturer = DB::transaction(fn () => Lecturer::create($data));

        return response()->json([
            'data' => $lecturer->only(['lecturer_code', 'name']),
        ], 201);
    }

    public function index(): JsonResponse
    {
        $lecturers = Lecturer::query()
            ->select(['lecturer_code', 'name'])
            ->orderBy('lecturer_code')
            ->paginate(25);

        return response()->json($lecturers);
    }

    public function show(string $lecturerCode): JsonResponse
    {
        $lecturer = Lecturer::query()->findOrFail($lecturerCode);

        return response()->json([
            'data' => $lecturer->only(['lecturer_code', 'name']),
        ]);
    }

    public function update(Request $request, string $lecturerCode): JsonResponse
    {
        Lecturer::query()->findOrFail($lecturerCode);

        $data = $request->validate([
            'lecturer_code' => [
                'sometimes',
                'required',
                'alpha_dash:ascii',
                'max:255',
                Rule::unique('lecturers', 'lecturer_code')->ignore($lecturerCode, 'lecturer_code'),
            ],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
        ]);

        $lecturer = MasterCodeUpdater::update(
            Lecturer::class,
            'lecturers',
            'lecturer_code',
            $lecturerCode,
            $data,
            [
                ['academic_schedules', 'lecturer_code', 'lecturers'],
            ],
            fn (Lecturer $l): bool => $l->academicSchedules()->exists(),
        );

        return response()->json([
            'data' => $lecturer->only(['lecturer_code', 'name']),
        ]);
    }

    public function destroy(string $lecturerCode): Response
    {
        DB::transaction(function () use ($lecturerCode): void {
            $lecturer = Lecturer::query()->lockForUpdate()->findOrFail($lecturerCode);

            abort_if(
                $lecturer->academicSchedules()->exists(),
                409,
                'Dosen masih dipakai dalam jadwal akademik.'
            );

            $lecturer->delete();
        });

        return response()->noContent();
    }
}
