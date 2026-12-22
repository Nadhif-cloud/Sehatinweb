<?php

namespace Tests\Feature;

use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProgramFileUploadTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Task 01, 02, & 04: Gambar valid (1.2 MB) berhasil diunggah ke storage, path tersimpan di DB, dan tampil di halaman.
     */
    public function test_valid_image_is_stored_in_public_disk_path_saved_in_database_and_displayed(): void
    {
        Storage::fake('public');
        $user = User::factory()->admin()->create();

        $file = UploadedFile::fake()->image('senam-pagi.jpg', 800, 600)->size(1200);

        $response = $this->actingAs($user)->post(route('programs.store'), [
            'nama' => 'Senam Kebugaran Pagi',
            'deskripsi' => 'Latihan peregangan 20 menit untuk menjaga fleksibilitas tubuh.',
            'image' => $file,
        ]);

        $response->assertRedirect(route('programs.index'));

        $program = Program::query()->first();
        $this->assertNotNull($program);
        $this->assertNotNull($program->image);
        $this->assertStringStartsWith('programs/', $program->image);

        // Pastikan file fisik benar-benar ada di disk public.
        Storage::disk('public')->assertExists($program->image);

        // Pastikan gambar ditampilkan menggunakan asset('storage/' . $program->image) pada index & show.
        $this->actingAs($user)
            ->get(route('programs.index'))
            ->assertOk()
            ->assertSee('storage/'.$program->image);

        $this->actingAs($user)
            ->get(route('programs.show', $program))
            ->assertOk()
            ->assertSee('storage/'.$program->image);
    }

    /**
     * Task 03 Skenario 1: Request tanpa file ditolak oleh aturan required.
     */
    public function test_upload_fails_when_image_is_missing(): void
    {
        Storage::fake('public');
        $user = User::factory()->admin()->create();

        $response = $this->actingAs($user)->post(route('programs.store'), [
            'nama' => 'Program Tanpa Gambar',
            'deskripsi' => 'Mencoba simpan tanpa melampirkan gambar.',
        ]);

        $response->assertSessionHasErrors('image');
        $this->assertDatabaseCount('programs', 0);
    }

    /**
     * Task 03 Skenario 2: File selain gambar (contoh: PDF 0.5 MB) ditolak oleh aturan image.
     */
    public function test_upload_fails_when_file_is_pdf_instead_of_image(): void
    {
        Storage::fake('public');
        $user = User::factory()->admin()->create();

        $pdf = UploadedFile::fake()->create('panduan-sehat.pdf', 500, 'application/pdf');

        $response = $this->actingAs($user)->post(route('programs.store'), [
            'nama' => 'Program Dokumen PDF',
            'deskripsi' => 'Mencoba mengunggah dokumen PDF.',
            'image' => $pdf,
        ]);

        $response->assertSessionHasErrors('image');
        $this->assertDatabaseCount('programs', 0);
    }

    /**
     * Task 03 Skenario 3: Gambar lebih dari 2048 KB (contoh: 3 MB) ditolak oleh aturan max:2048.
     */
    public function test_upload_fails_when_image_exceeds_2048_kb(): void
    {
        Storage::fake('public');
        $user = User::factory()->admin()->create();

        $largeImage = UploadedFile::fake()->image('foto-besar.jpg')->size(3072);

        $response = $this->actingAs($user)->post(route('programs.store'), [
            'nama' => 'Program Gambar Besar',
            'deskripsi' => 'Mencoba mengunggah gambar berukuran 3 MB.',
            'image' => $largeImage,
        ]);

        $response->assertSessionHasErrors('image');
        $this->assertDatabaseCount('programs', 0);
    }

    /**
     * Checklist CRUD Lama: Edit tanpa ganti gambar mempertahankan gambar lama, ganti gambar menghapus file lama, dan hapus membersihkan storage.
     */
    public function test_existing_crud_update_and_delete_manage_storage_files_properly(): void
    {
        Storage::fake('public');
        $user = User::factory()->admin()->create();

        $oldPath = UploadedFile::fake()->image('lama.jpg')->store('programs', 'public');
        $program = Program::create([
            'nama' => 'Menu Sarapan Sehat',
            'deskripsi' => 'Deskripsi awal.',
            'image' => $oldPath,
        ]);

        // 1. Update teks saja tanpa unggah gambar baru -> gambar lama tetap tersimpan.
        $this->actingAs($user)->put(route('programs.update', $program), [
            'nama' => 'Menu Sarapan Bergizi',
            'deskripsi' => 'Deskripsi telah diperbarui.',
        ])->assertRedirect(route('programs.index'));

        $program->refresh();
        $this->assertSame($oldPath, $program->image);
        Storage::disk('public')->assertExists($oldPath);

        // 2. Update dengan gambar baru -> gambar lama dihapus dari storage dan diganti gambar baru.
        $newImage = UploadedFile::fake()->image('baru.jpg')->size(600);
        $this->actingAs($user)->put(route('programs.update', $program), [
            'nama' => 'Menu Sarapan Bergizi',
            'deskripsi' => 'Deskripsi dengan foto baru.',
            'image' => $newImage,
        ])->assertRedirect(route('programs.index'));

        $program->refresh();
        $this->assertNotSame($oldPath, $program->image);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($program->image);

        // 3. Hapus program -> file gambar di storage ikut terhapus bersama record database.
        $currentPath = $program->image;
        $this->actingAs($user)->delete(route('programs.destroy', $program))
            ->assertRedirect(route('programs.index'));

        Storage::disk('public')->assertMissing($currentPath);
        $this->assertDatabaseMissing('programs', ['id' => $program->id]);
    }
}
