<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProgramRequest;
use App\Http\Requests\UpdateProgramRequest;
use App\Models\Exercise;
use App\Models\Program;
use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProgramController extends Controller
{
    /**
     * Tampilkan daftar seluruh program beserta gambar masing-masing.
     */
    public function index(): View
    {
        // Ambil semua program dari database, urut berdasarkan ID.
        $programs = Program::query()->orderBy('id')->get();
        $exercises = Exercise::query()->orderBy('day_of_week')->orderBy('id')->get();
        $recipes = Recipe::query()->orderBy('id')->get();

        return view('programs.index', [
            'programs' => $programs,
            'exercises' => $exercises,
            'recipes' => $recipes,
        ]);
    }

    /**
     * Tampilkan form tambah program baru lengkap dengan input upload gambar.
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

    public function store(StoreProgramRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        // Ambil file dari input image lalu simpan ke storage/app/public/programs.
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $validated['image'] = $file->store('programs', 'public');
        }

        // Simpan data program beserta path gambar ke tabel programs.
        Program::create($validated);

        return redirect()->route('programs.index')->with('success', 'Program dan gambar berhasil ditambahkan.');
    }

    
    public function show(Program $program): View
    {
        // Tampilkan detail program yang dipilih.
        return view('programs.show', ['program' => $program]);
    }

    /**
     * Tampilkan form edit dengan data dan gambar program saat ini.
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
     * Perbarui data program; jika pengguna mengunggah gambar baru, ganti file lama di storage.
     */
    public function update(UpdateProgramRequest $request, Program $program): RedirectResponse
    {
        $validated = $request->validated();

        if ($request->hasFile('image')) {
            // Hapus file gambar lama dari storage agar tidak menyisakan file tak terpakai.
            if ($program->image && Storage::disk('public')->exists($program->image)) {
                Storage::disk('public')->delete($program->image);
            }

            // Simpan gambar baru ke disk public dan perbarui nilai path pada database.
            $validated['image'] = $request->file('image')->store('programs', 'public');
        } else {
            // Pertahankan path gambar lama apabila pengguna tidak memilih file baru.
            unset($validated['image']);
        }

        $program->update($validated);

        return redirect()->route('programs.index')->with('success', 'Program berhasil diperbarui.');
    }

    /**
     * Hapus record program dari database sekaligus membersihkan file gambar fisiknya di storage.
     */
    public function destroy(Program $program): RedirectResponse
    {
        // Hapus file fisik di storage public jika program memiliki gambar.
        if ($program->image && Storage::disk('public')->exists($program->image)) {
            Storage::disk('public')->delete($program->image);
        }

        // Hapus record program dari database.
        $program->delete();

        return redirect()->route('programs.index')->with('success', 'Program berhasil dihapus.');
    }
}
