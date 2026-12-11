<?php

use App\Models\Buku;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('authenticated user can create book with valid genre and cover', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $genre = Genre::create(['name' => 'Fiksi']);
    $file = UploadedFile::fake()->image('cover.jpg', 400, 600);

    $response = $this->actingAs($user)->post(route('buku.store'), [
        'judul' => 'Laskar Pelangi',
        'harga' => 85000,
        'deskripsi' => 'Novel inspiratif dari Belitung.',
        'genre_id' => $genre->id,
        'gambar_cover' => $file,
    ]);

    $response->assertRedirect(route('buku'));

    $buku = Buku::first();
    expect($buku)->not->toBeNull()
        ->and($buku->genre_id)->toBe($genre->id)
        ->and($buku->gambar_cover)->toStartWith('buku/cover/');

    Storage::disk('public')->assertExists($buku->gambar_cover);
});

test('create book validates cover type, size, and genre', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $genre = Genre::create(['name' => 'Sains']);

    // Missing cover & invalid genre
    $this->actingAs($user)->post(route('buku.store'), [
        'judul' => 'Buku Tanpa Cover',
        'harga' => 50000,
        'deskripsi' => 'Deskripsi',
        'genre_id' => 9999,
    ])->assertSessionHasErrors(['genre_id', 'gambar_cover']);

    // Invalid file type
    $this->actingAs($user)->post(route('buku.store'), [
        'judul' => 'Buku PDF',
        'harga' => 50000,
        'deskripsi' => 'Deskripsi',
        'genre_id' => $genre->id,
        'gambar_cover' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
    ])->assertSessionHasErrors(['gambar_cover']);

    // File > 2MB (2048 KB)
    $this->actingAs($user)->post(route('buku.store'), [
        'judul' => 'Buku Besar',
        'harga' => 50000,
        'deskripsi' => 'Deskripsi',
        'genre_id' => $genre->id,
        'gambar_cover' => UploadedFile::fake()->image('huge.png')->size(2049),
    ])->assertSessionHasErrors(['gambar_cover']);
});

test('edit book preserves old cover when no new file uploaded and replaces when new file uploaded', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $genre1 = Genre::create(['name' => 'Fiksi']);
    $genre2 = Genre::create(['name' => 'Sejarah']);

    $oldPath = UploadedFile::fake()->image('old.jpg')->store('buku/cover', 'public');

    $buku = Buku::create([
        'judul' => 'Bumi Manusia',
        'harga' => 95000,
        'deskripsi' => 'Karya Pramoedya.',
        'genre_id' => $genre1->id,
        'gambar_cover' => $oldPath,
    ]);

    // Edit without new cover
    $this->actingAs($user)->put(route('buku.update', $buku->id), [
        'judul' => 'Bumi Manusia Edisi Baru',
        'harga' => 100000,
        'deskripsi' => 'Karya Pramoedya.',
        'genre_id' => $genre2->id,
    ])->assertRedirect(route('buku'));

    $buku->refresh();
    expect($buku->gambar_cover)->toBe($oldPath)
        ->and($buku->genre_id)->toBe($genre2->id);
    Storage::disk('public')->assertExists($oldPath);

    // Edit with new cover
    $newFile = UploadedFile::fake()->image('new.webp');
    $this->actingAs($user)->put(route('buku.update', $buku->id), [
        'judul' => 'Bumi Manusia Edisi Baru',
        'harga' => 100000,
        'deskripsi' => 'Karya Pramoedya.',
        'genre_id' => $genre2->id,
        'gambar_cover' => $newFile,
    ])->assertRedirect(route('buku'));

    $buku->refresh();
    expect($buku->gambar_cover)->not->toBe($oldPath);
    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($buku->gambar_cover);
});

test('book list displays cover and placeholder for books without cover', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $genre = Genre::create(['name' => 'Fiksi']);

    $coverPath = UploadedFile::fake()->image('cover.png')->store('buku/cover', 'public');

    Buku::create([
        'judul' => 'Buku Dengan Cover',
        'harga' => 50000,
        'deskripsi' => 'Ada covernya.',
        'genre_id' => $genre->id,
        'gambar_cover' => $coverPath,
    ]);

    Buku::create([
        'judul' => 'Buku Lama',
        'harga' => 40000,
        'deskripsi' => 'Belum ada cover.',
        'genre_id' => $genre->id,
        'gambar_cover' => null,
    ]);

    $response = $this->actingAs($user)->get(route('buku'));
    $response->assertOk()
        ->assertSee('Buku Dengan Cover')
        ->assertSee('Buku Lama')
        ->assertSee('Belum ada cover')
        ->assertSee('Unduh Cover');
});

test('download cover returns attachment or 404 when missing', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $genre = Genre::create(['name' => 'Fiksi']);

    $coverPath = UploadedFile::fake()->image('cover.jpg')->store('buku/cover', 'public');

    $bukuWithCover = Buku::create([
        'judul' => 'Laskar Pelangi',
        'harga' => 85000,
        'deskripsi' => 'Novel.',
        'genre_id' => $genre->id,
        'gambar_cover' => $coverPath,
    ]);

    $bukuWithoutCover = Buku::create([
        'judul' => 'Buku Tanpa Cover',
        'harga' => 40000,
        'deskripsi' => 'Kosong.',
        'genre_id' => $genre->id,
        'gambar_cover' => null,
    ]);

    $this->actingAs($user)
        ->get(route('buku.cover.download', $bukuWithCover->id))
        ->assertOk()
        ->assertHeader('content-disposition', 'attachment; filename=laskar-pelangi-cover.jpg');

    $this->actingAs($user)
        ->get(route('buku.cover.download', $bukuWithoutCover->id))
        ->assertNotFound();
});
