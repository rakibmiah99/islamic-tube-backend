<?php

use App\Models\Admin;
use App\Models\QuranAyah;
use App\Models\QuranSurah;
use App\Utils\QuranImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    Http::preventStrayRequests();
    $this->actingAs(Admin::factory()->create(), 'admin');
});

/**
 * @return array<string, mixed>
 */
function surahEdition(string $text): array
{
    return [
        'number' => 1, 'name' => 'الفاتحة', 'englishName' => 'Al-Faatiha', 'englishNameTranslation' => 'The Opening', 'revelationType' => 'Meccan',
        'ayahs' => array_map(fn (int $n): array => [
            'number' => $n, 'numberInSurah' => $n, 'text' => "{$text} {$n}", 'juz' => 1, 'manzil' => 1, 'page' => 1, 'ruku' => 1,
            'hizbQuarter' => 1, 'sajda' => $n === 2 ? ['id' => 1] : false, 'audio' => "https://audio.test/{$n}.mp3", 'audioSecondary' => [],
        ], [1, 2]),
    ];
}

function importFatiha(): QuranSurah
{
    Http::fake(['*/surah/1/editions/*' => Http::response(['data' => [surahEdition('arabic'), surahEdition('বাংলা'), surahEdition('english')]])]);
    (new QuranImporter)->importSurah(1);

    return QuranSurah::sole();
}

it('keeps guests out', function () {
    auth('admin')->logout();

    $this->get('/admin/quran/surahs')->assertRedirect(route('admin.login'));
    $this->post('/admin/quran/import')->assertRedirect(route('admin.login'));
});

it('shows every page before and after data exists', function () {
    foreach (['surahs.index', 'paras', 'ayahs.index'] as $page) {
        $this->get(route("admin.quran.{$page}"))->assertOk();
    }

    $surah = importFatiha();

    $this->get(route('admin.quran.surahs.index'))->assertSee('আল-ফাতিহা');
    $this->get(route('admin.quran.surahs.show', $surah->id))->assertOk()->assertSeeInOrder(['বাংলা 1', 'বাংলা 2'])->assertSee('https://audio.test/1.mp3');
    $this->get(route('admin.quran.paras'))->assertSee('আল-ফাতিহা : 1')->assertSee('আল-ফাতিহা : 2');
});

it('searches surahs and ayahs', function () {
    importFatiha();

    $this->get(route('admin.quran.surahs.index', ['search' => 'faati']))->assertSee('আল-ফাতিহা');
    $this->get(route('admin.quran.surahs.index', ['search' => '7']))->assertSee('No surah matches');
    $this->get(route('admin.quran.surahs.index', ['type' => 'Medinan']))->assertSee('No surah matches');

    $this->get(route('admin.quran.ayahs.index', ['search' => 'বাংলা 2']))->assertSee('english 2')->assertDontSee('english 1');
    $this->get(route('admin.quran.ayahs.index', ['sajda' => 1]))->assertSee('english 2')->assertDontSee('english 1');
    $this->get(route('admin.quran.ayahs.index', ['juz' => 2]))->assertSee('No ayah found.');
});

it('edits a surah and an ayah without changing the order', function () {
    $surah = importFatiha();
    $ayah = QuranAyah::where('number_in_surah', 1)->sole();

    $this->put(route('admin.quran.surahs.update', $surah->id), [
        'name_in_bn' => 'ফাতিহা', 'name_in_en' => 'Fatiha', 'name_in_ar' => 'الفاتحة', 'translate_in_bn' => 'সূচনা', 'revelation_type' => 'Meccan',
    ])->assertSessionHasNoErrors();
    $this->put(route('admin.quran.ayahs.update', $ayah->id), ['text_in_ar' => 'ar', 'text_in_bn' => 'সংশোধিত', 'audio_in_ar' => ''])
        ->assertRedirect(route('admin.quran.surahs.show', $surah->id).'#ayah-1');

    expect($surah->refresh()->name_in_bn)->toBe('ফাতিহা')
        ->and($surah->quran_ayahs->pluck('text_in_bn')->all())->toBe(['সংশোধিত', 'বাংলা 2']);
});

it('syncs one surah, keeping its id and not duplicating ayahs', function () {
    $surah = importFatiha();

    $this->post(route('admin.quran.surahs.sync', $surah->id))->assertSessionHas('success');

    expect(QuranSurah::sole()->id)->toBe($surah->id)->and(QuranAyah::count())->toBe(2);
});

it('changes nothing when a download fails', function () {
    Http::fake(['*' => Http::response([], 500)]);

    $this->post(route('admin.quran.import'))->assertSessionHas('error');

    expect(QuranSurah::count())->toBe(0);
});

it('downloads ayah audio named after the surah and ayah', function () {
    $surah = importFatiha();
    $ayah = QuranAyah::where('number_in_surah', 2)->sole();
    $ayah->forceFill(['audio_in_ar' => 'https://cdn.islamic.network/quran/audio/128/ar.alafasy/2.mp3'])->save();
    Http::fake(['cdn.islamic.network/*' => Http::response('mp3-bytes')]);

    $this->get(route('admin.quran.surahs.show', $surah->id))->assertSee(route('admin.quran.ayahs.download', $ayah->id));

    $response = $this->get(route('admin.quran.ayahs.download', $ayah->id))
        ->assertOk()
        ->assertDownload('al-faatiha-ayat-no-2.mp3');

    expect($response->streamedContent())->toBe('mp3-bytes');
});

it('does not fetch audio from other hosts on the server', function () {
    importFatiha();
    $ayah = QuranAyah::where('number_in_surah', 1)->sole();
    $ayah->forceFill(['audio_in_ar' => 'http://127.0.0.1/secret'])->save();

    $this->get(route('admin.quran.ayahs.download', $ayah->id))->assertRedirect('http://127.0.0.1/secret');

    Http::assertSentCount(1);
});
