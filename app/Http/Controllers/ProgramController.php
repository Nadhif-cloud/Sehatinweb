<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProgramRequest;
use App\Http\Requests\UpdateProgramRequest;
use App\Models\Program;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProgramController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        // Ambil semua program dari database, urut berdasarkan ID.
        $programs = Program::query()->orderBy('id')->get();

        return view('programs.index', ['programs' => $programs]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        // Siapkan form kosong untuk menambah program baru.
        return view('programs.form', [
            'program' => new Program,
            'formTitle' => 'Tambah Program',
            'formAction' => route('programs.store'),
            'formMethod' => 'POST',
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProgramRequest $request): RedirectResponse
    {
        // Simpan hanya input yang sudah lolos validasi.
        Program::create($request->validated());

        return redirect()->route('programs.index')->with('success', 'Program berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Program $program): View
    {
        // Tampilkan detail program yang dipilih.
        return view('programs.show', ['program' => $program]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Program $program): View
    {
        // Buka form dengan data program yang akan diedit.
        return view('programs.form', [
            'program' => $program,
            'formTitle' => 'Edit Program',
            'formAction' => route('programs.update', $program),
            'formMethod' => 'PUT',
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProgramRequest $request, Program $program): RedirectResponse
    {
        // Perbarui data dengan input yang sudah lolos validasi.
        $program->update($request->validated());

        return redirect()->route('programs.index')->with('success', 'Program berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Program $program): RedirectResponse
    {
        // Hapus program yang dipilih dari database.
        $program->delete();

        return redirect()->route('programs.index')->with('success', 'Program berhasil dihapus.');
    }
}
