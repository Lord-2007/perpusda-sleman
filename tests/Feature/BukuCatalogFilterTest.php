<?php

use App\Models\Buku;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('search q matches judul or deskripsi and combines with genre and price filters', function () {
    $user = User::factory()->create();
    $fiksi = Genre::create(['name' => 'Fiksi']);
    $sejarah = Genre::create(['name' => 'Sejarah']);

    Buku::create([
        'judul' => 'Bumi Manusia',
        'harga' => 95000,
        'deskripsi' => 'Novel sejarah Indonesia.',
        'genre_id' => $fiksi->id,
    ]);

    Buku::create([
        'judul' => 'Jejak Langkah',
        'harga' => 110000,
        'deskripsi' => 'Kisah di bumi Nusantara.',
        'genre_id' => $fiksi->id,
    ]);

    Buku::create([
        'judul' => 'Bumi Nusantara',
        'harga' => 150000,
        'deskripsi' => 'Buku sejarah lengkap.',
        'genre_id' => $sejarah->id,
    ]);

    // Search q=bumi matches all 3 (judul or deskripsi)
    $this->actingAs($user)
        ->get(route('buku', ['q' => 'bumi']))
        ->assertOk()
        ->assertSee('Bumi Manusia')
        ->assertSee('Jejak Langkah')
        ->assertSee('Bumi Nusantara');

    // Combined with genre_id=fiksi and harga_max=100000 -> only Bumi Manusia
    $this->actingAs($user)
        ->get(route('buku', [
            'q' => 'bumi',
            'genre_id' => $fiksi->id,
            'harga_min' => 80000,
            'harga_max' => 100000,
        ]))
        ->assertOk()
        ->assertSee('Bumi Manusia')
        ->assertDontSee('Jejak Langkah')
        ->assertDontSee('Bumi Nusantara');
});

test('price filter works with only min, only max, or both inclusive', function () {
    $user = User::factory()->create();
    $genre = Genre::create(['name' => 'Umum']);

    Buku::create(['judul' => 'Buku Murah', 'harga' => 30000, 'deskripsi' => 'A', 'genre_id' => $genre->id]);
    Buku::create(['judul' => 'Buku Sedang', 'harga' => 70000, 'deskripsi' => 'B', 'genre_id' => $genre->id]);
    Buku::create(['judul' => 'Buku Mahal', 'harga' => 120000, 'deskripsi' => 'C', 'genre_id' => $genre->id]);

    $this->actingAs($user)
        ->get(route('buku', ['harga_min' => 70000]))
        ->assertOk()
        ->assertDontSee('Buku Murah')
        ->assertSee('Buku Sedang')
        ->assertSee('Buku Mahal');

    $this->actingAs($user)
        ->get(route('buku', ['harga_max' => 70000]))
        ->assertOk()
        ->assertSee('Buku Murah')
        ->assertSee('Buku Sedang')
        ->assertDontSee('Buku Mahal');
});

test('catalog validates q, genre_id, harga_min, and harga_max', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('buku', [
            'q' => str_repeat('a', 101),
            'genre_id' => 9999,
            'harga_min' => -100,
            'harga_max' => -50,
        ]))
        ->assertSessionHasErrors(['q', 'genre_id', 'harga_min', 'harga_max']);

    $this->actingAs($user)
        ->get(route('buku', [
            'harga_min' => 100000,
            'harga_max' => 50000,
        ]))
        ->assertSessionHasErrors(['harga_max']);
});

test('catalog paginates 9 books per page and preserves query parameters', function () {
    $user = User::factory()->create();
    $genre = Genre::create(['name' => 'Fiksi']);

    for ($i = 1; $i <= 12; $i++) {
        $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
        Buku::create([
            'judul' => "Buku Koleksi {$num}",
            'harga' => 50000,
            'deskripsi' => 'Deskripsi',
            'genre_id' => $genre->id,
        ]);
    }

    $response = $this->actingAs($user)
        ->get(route('buku', ['q' => 'Koleksi', 'genre_id' => $genre->id]));

    $response->assertOk()
        ->assertSee('Menampilkan')
        ->assertSee('dari')
        ->assertSee('12')
        ->assertSee('Buku Koleksi 12')
        ->assertDontSee('Buku Koleksi 01')
        ->assertSee('q=Koleksi', false)
        ->assertSee('genre_id=' . $genre->id, false);
});

test('catalog shows empty state with reset link when no books match active filters', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('buku', ['q' => 'tidak-ada-buku']))
        ->assertOk()
        ->assertSee('Tidak ada buku ditemukan')
        ->assertSee('Hapus Semua Filter');
});
