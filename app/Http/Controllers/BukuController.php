<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use App\Models\Genre;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BukuController extends Controller
{
    public function index(Request $request): View
    {
        $rules = [
            'q' => ['nullable', 'string', 'max:100'],
            'genre_id' => ['nullable', 'integer', 'exists:genres,id'],
            'harga_min' => ['nullable', 'integer', 'min:0'],
            'harga_max' => ['nullable', 'integer', 'min:0'],
        ];

        if ($request->filled('harga_min')) {
            $rules['harga_max'][] = 'gte:harga_min';
        }

        $validated = $request->validate($rules, [
            'q.max' => 'Kata kunci pencarian maksimal 100 karakter.',
            'genre_id.exists' => 'Genre yang dipilih tidak valid.',
            'harga_min.integer' => 'Harga minimum harus berupa bilangan bulat.',
            'harga_min.min' => 'Harga minimum tidak boleh negatif.',
            'harga_max.integer' => 'Harga maksimum harus berupa bilangan bulat.',
            'harga_max.min' => 'Harga maksimum tidak boleh negatif.',
            'harga_max.gte' => 'Harga maksimum tidak boleh lebih kecil dari harga minimum.',
        ]);

        $query = Buku::query()->with('genre');

        if (!empty($validated['q'])) {
            $q = $validated['q'];
            $query->where(function ($subQuery) use ($q) {
                $subQuery->where('judul', 'like', '%' . $q . '%')
                    ->orWhere('deskripsi', 'like', '%' . $q . '%');
            });
        }

        if (!empty($validated['genre_id'])) {
            $query->where('genre_id', $validated['genre_id']);
        }

        if (isset($validated['harga_min'])) {
            $query->where('harga', '>=', $validated['harga_min']);
        }

        if (isset($validated['harga_max'])) {
            $query->where('harga', '<=', $validated['harga_max']);
        }

        $bukuList = $query->latest()->orderByDesc('id')->paginate(9)->withQueryString();

        return view('buku.index', [
            'bukuList' => $bukuList,
            'genres' => Genre::orderBy('name')->get(),
            'filters' => $validated,
        ]);
    }

    public function create(): View
    {
        return view('buku.create', [
            'genres' => Genre::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'harga' => ['required', 'integer', 'min:0'],
            'deskripsi' => ['required', 'string', 'max:255'],
            'genre_id' => ['required', 'exists:genres,id'],
            'gambar_cover' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ]);

        $data['gambar_cover'] = $request->file('gambar_cover')->store('buku/cover', 'public');

        Buku::create($data);

        return redirect()->route('buku');
    }

    public function edit($id): View
    {
        $buku = Buku::findOrFail($id);
        $genres = Genre::orderBy('name')->get();

        return view('buku.edit', [
            'buku' => $buku,
            'genres' => $genres,
        ]);
    }

    public function update(Request $request, Buku $buku)
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'harga' => ['required', 'integer', 'min:0'],
            'deskripsi' => ['required', 'string', 'max:255'],
            'genre_id' => ['required', 'exists:genres,id'],
            'gambar_cover' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ]);

        $oldCover = null;
        if ($request->hasFile('gambar_cover')) {
            $oldCover = $buku->gambar_cover;
            $data['gambar_cover'] = $request->file('gambar_cover')->store('buku/cover', 'public');
        } else {
            unset($data['gambar_cover']);
        }

        $buku->update($data);

        if ($oldCover && Storage::disk('public')->exists($oldCover)) {
            Storage::disk('public')->delete($oldCover);
        }

        return redirect()->route('buku');
    }

    public function downloadCover(Buku $buku)
    {
        if (empty($buku->gambar_cover) || !Storage::disk('public')->exists($buku->gambar_cover)) {
            abort(404);
        }

        $extension = pathinfo($buku->gambar_cover, PATHINFO_EXTENSION);
        $filename = Str::slug($buku->judul) . '-cover' . ($extension ? '.' . $extension : '');

        return Storage::disk('public')->download($buku->gambar_cover, $filename);
    }

    public function destroy(Buku $buku)
    {
        $buku->delete();
        return redirect()->route('buku');
    }

    public function buku(): View
    {
        return $this->index();
    }
}
