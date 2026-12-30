<?php

use App\Models\QuranAyah;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function ayah(int $number, int $surah, int $inSurah, int $juz, int $page): void
{
    QuranAyah::insert([
        'surah_number' => $surah, 'number' => $number, 'number_in_surah' => $inSurah, 'juz' => $juz,
        'manzil' => 1, 'page' => $page, 'ruku' => 1, 'hizb_quarter' => 1, 'sajda' => json_encode(false),
        'audio_in_ar' => "https://example.com/{$number}.mp3",
    ]);
}

beforeEach(function () {
    ayah(1, 1, 1, 1, 1);
    ayah(2, 2, 1, 1, 2);
    ayah(3, 2, 2, 2, 2);
});

it('lists where each para starts and ends', function () {
    $this->getJson('/api/quran/juz')
        ->assertOk()
        ->assertJsonCount(2, 'figure')
        ->assertJsonPath('figure.0', [
            'number' => 1,
            'number_of_ayahs' => 2,
            'start' => ['surah_number' => 1, 'number_in_surah' => 1],
            'end' => ['surah_number' => 2, 'number_in_surah' => 1],
        ]);
});

it('returns the ayahs of a para and of a page in order', function () {
    $this->getJson('/api/quran/juz/1')->assertOk()->assertJsonPath('figure.ayahs.*.number', [1, 2]);
    $this->getJson('/api/quran/page/2')
        ->assertOk()
        ->assertJsonPath('figure.ayahs.*.number', [2, 3])
        ->assertJsonPath('figure.ayahs.0.audio_in_ar', 'https://example.com/2.mp3');
    $this->getJson('/api/quran/juz/31')->assertNotFound()->assertJsonPath('status', 'error');
});
