<x-layout>
    <main class="min-h-[calc(100vh-4.5rem)] bg-slate-50">
        <div class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16 lg:px-12">
            <header class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="max-w-2xl">
                    <h1 class="text-3xl font-semibold tracking-tight text-slate-900 sm:text-4xl">Ini adalah buku</h1>
                    <p class="mt-3 text-base leading-7 text-slate-600">Jelajahi koleksi buku pilihan kami di Perpusda Sleman</p>
                    <div aria-hidden="true" class="mt-6 h-1 w-16 rounded-full bg-gradient-to-r from-sky-600 to-sky-300"></div>
                </div>
                <a href="{{ route('buku.create') }}"
                    class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-xl bg-sky-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-600">
                    Tambah Buku
                </a>
            </header>

            @php
                $hasActiveFilters = !empty($filters['q'])
                    || !empty($filters['genre_id'])
                    || isset($filters['harga_min'])
                    || isset($filters['harga_max']);
            @endphp

            <section aria-label="Pencarian dan filter buku"
                class="mb-8 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/5 sm:p-6">
                <form action="{{ route('buku') }}" method="GET" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-12">
                    <div class="lg:col-span-4">
                        <label for="q" class="mb-1.5 block text-sm font-medium text-slate-700">Cari Buku</label>
                        <input type="text" id="q" name="q" value="{{ old('q', $filters['q'] ?? '') }}"
                            placeholder="Cari judul atau deskripsi..."
                            class="min-h-11 w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:ring-4 focus:ring-sky-500/10 {{ $errors->has('q') ? 'border-red-500 focus:border-red-600' : 'border-slate-300 hover:border-slate-400 focus:border-sky-500' }}">
                        @error('q')
                            <p role="alert" class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="lg:col-span-3">
                        <label for="genre_id" class="mb-1.5 block text-sm font-medium text-slate-700">Genre</label>
                        <select id="genre_id" name="genre_id"
                            class="min-h-11 w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:ring-4 focus:ring-sky-500/10 {{ $errors->has('genre_id') ? 'border-red-500 focus:border-red-600' : 'border-slate-300 hover:border-slate-400 focus:border-sky-500' }}">
                            <option value="">Semua Genre</option>
                            @foreach ($genres as $genre)
                                <option value="{{ $genre->id }}" @selected(old('genre_id', $filters['genre_id'] ?? '') == $genre->id)>
                                    {{ $genre->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('genre_id')
                            <p role="alert" class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="lg:col-span-2">
                        <label for="harga_min" class="mb-1.5 block text-sm font-medium text-slate-700">Harga Min</label>
                        <input type="number" id="harga_min" name="harga_min" min="0" step="1"
                            value="{{ old('harga_min', $filters['harga_min'] ?? '') }}" placeholder="0"
                            class="min-h-11 w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:ring-4 focus:ring-sky-500/10 {{ $errors->has('harga_min') ? 'border-red-500 focus:border-red-600' : 'border-slate-300 hover:border-slate-400 focus:border-sky-500' }}">
                        @error('harga_min')
                            <p role="alert" class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="lg:col-span-2">
                        <label for="harga_max" class="mb-1.5 block text-sm font-medium text-slate-700">Harga Max</label>
                        <input type="number" id="harga_max" name="harga_max" min="0" step="1"
                            value="{{ old('harga_max', $filters['harga_max'] ?? '') }}" placeholder="Maksimal"
                            class="min-h-11 w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:ring-4 focus:ring-sky-500/10 {{ $errors->has('harga_max') ? 'border-red-500 focus:border-red-600' : 'border-slate-300 hover:border-slate-400 focus:border-sky-500' }}">
                        @error('harga_max')
                            <p role="alert" class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-1">
                        <button type="submit"
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-600">
                            Filter
                        </button>
                    </div>

                    @if ($hasActiveFilters)
                        <div class="sm:col-span-2 lg:col-span-12 flex justify-end">
                            <a href="{{ route('buku') }}"
                                class="inline-flex items-center text-sm font-medium text-slate-600 hover:text-sky-700">
                                Reset Filter
                            </a>
                        </div>
                    @endif
                </form>
            </section>

            @if ($bukuList->total() > 0)
                <div class="mb-5 flex items-center justify-between text-sm text-slate-600">
                    <p>
                        Menampilkan <span class="font-semibold text-slate-900">{{ $bukuList->firstItem() }}–{{ $bukuList->lastItem() }}</span>
                        dari <span class="font-semibold text-slate-900">{{ $bukuList->total() }}</span> buku
                    </p>
                </div>
            @endif

            @if ($bukuList->isEmpty())
                <div class="rounded-2xl border border-slate-200 bg-white p-10 text-center shadow-sm">
                    <h2 class="text-lg font-semibold text-slate-900">Tidak ada buku ditemukan</h2>
                    <p class="mt-2 text-sm text-slate-600">
                        @if ($hasActiveFilters)
                            Tidak ada buku yang cocok dengan kata kunci atau filter yang dipilih.
                        @else
                            Belum ada buku yang tersedia di katalog saat ini.
                        @endif
                    </p>
                    @if ($hasActiveFilters)
                        <div class="mt-5">
                            <a href="{{ route('buku') }}"
                                class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 hover:text-slate-900">
                                Hapus Semua Filter
                            </a>
                        </div>
                    @endif
                </div>
            @else
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($bukuList as $buku)
                        <x-card :buku="$buku" />
                    @endforeach
                </div>

                @if ($bukuList->hasPages())
                    <div class="mt-8">
                        {{ $bukuList->links() }}
                    </div>
                @endif
            @endif
        </div>
    </main>
</x-layout>
