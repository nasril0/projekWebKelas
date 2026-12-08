<?php

namespace App\Http\Controllers;

use App\Models\UploadedFile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileController extends Controller
{
    /**
     * Daftar file milik user yang sedang login.
     */
    public function index(Request $request): JsonResponse
    {
        $files = $request->user()
            ->files()
            ->latest()
            ->get()
            ->map(fn (UploadedFile $file) => $this->formatFile($file));

        return response()->json(['data' => $files]);
    }

    /**
     * Simpan file upload ke private storage (storage/app/private).
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'file.required' => 'Pilih file yang ingin diunggah.',
            'file.mimes' => 'Hanya file JPG, JPEG, PNG, atau PDF yang diperbolehkan.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $upload = $request->file('file');
        $user = $request->user();

        // Disimpan di disk "local" (private), bukan public.
        $path = $upload->store('uploads/'.$user->id, 'local');

        $file = $user->files()->create([
            'original_name' => $upload->getClientOriginalName(),
            'stored_path' => $path,
            'mime_type' => $upload->getMimeType(),
            'size' => $upload->getSize(),
        ]);

        return response()->json([
            'message' => 'File berhasil diunggah.',
            'data' => $this->formatFile($file),
        ], 201);
    }

    /**
     * Unduh file; hanya pemilik file yang boleh mengakses.
     */
    public function download(Request $request, UploadedFile $file): StreamedResponse
    {
        $this->authorizeOwner($request, $file);

        $disk = Storage::disk('local');

        abort_unless($disk->exists($file->stored_path), 404, 'File tidak ditemukan pada storage.');

        return $disk->download($file->stored_path, $file->original_name);
    }

    /**
     * Hapus file dari storage sekaligus dari database.
     */
    public function destroy(Request $request, UploadedFile $file): JsonResponse
    {
        $this->authorizeOwner($request, $file);

        $disk = Storage::disk('local');

        if ($disk->exists($file->stored_path)) {
            $disk->delete($file->stored_path);
        }

        $file->delete();

        return response()->json(['message' => 'File berhasil dihapus.']);
    }

    private function authorizeOwner(Request $request, UploadedFile $file): void
    {
        abort_unless(
            $file->user_id === $request->user()->id,
            403,
            'Anda tidak berhak mengakses file ini.'
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function formatFile(UploadedFile $file): array
    {
        return [
            'id' => $file->id,
            'original_name' => $file->original_name,
            'mime_type' => $file->mime_type,
            'size' => $file->size,
            'size_human' => $this->humanSize((int) $file->size),
            'created_at' => $file->created_at?->format('d M Y H:i'),
            'download_url' => route('files.download', $file),
        ];
    }

    private function humanSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $size = $bytes;
        $unit = 0;

        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            $unit++;
        }

        return round($size, 1).' '.$units[$unit];
    }
}
