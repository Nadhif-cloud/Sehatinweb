<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProgramRequest;
use App\Http\Requests\UpdateProgramRequest;
use App\Models\Program;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

/** Menangani CRUD program untuk REST API termasuk dukungan upload gambar ke storage public. */
class ProgramApiController extends Controller
{
    /** GET /api/programs: ambil seluruh program dari database. */
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Program::query()->orderBy('id')->get(),
        ]);
    }

    /** POST /api/programs: validasi dan simpan program baru (beserta file image jika dikirim). */
    public function store(StoreProgramRequest $request): JsonResponse
    {
        $validated = $request->validated();

        // Jika request multipart menyertakan file image, simpan ke disk public.
        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('programs', 'public');
        }

        $program = Program::create($validated);

        return response()->json([
            'message' => 'Program berhasil ditambahkan.',
            'data' => $program,
        ], 201);
    }

    /** GET /api/programs/{program}: tampilkan satu program berdasarkan ID. */
    public function show(Program $program): JsonResponse
    {
        return response()->json(['data' => $program]);
    }

    /** PUT/PATCH /api/programs/{program}: perbarui data dan ganti file gambar bila ada upload baru. */
    public function update(UpdateProgramRequest $request, Program $program): JsonResponse
    {
        $validated = $request->validated();

        if ($request->hasFile('image')) {
            if ($program->image && Storage::disk('public')->exists($program->image)) {
                Storage::disk('public')->delete($program->image);
            }

            $validated['image'] = $request->file('image')->store('programs', 'public');
        } else {
            unset($validated['image']);
        }

        $program->update($validated);

        return response()->json([
            'message' => 'Program berhasil diperbarui.',
            'data' => $program->refresh(),
        ]);
    }

    /** DELETE /api/programs/{program}: hapus file gambar fisik di storage dan record di database. */
    public function destroy(Program $program): JsonResponse
    {
        if ($program->image && Storage::disk('public')->exists($program->image)) {
            Storage::disk('public')->delete($program->image);
        }

        $program->delete();

        return response()->json(['message' => 'Program berhasil dihapus.']);
    }
}
