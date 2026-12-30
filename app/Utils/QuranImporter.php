<?php

namespace App\Utils;

use App\Models\QuranAyah;
use App\Models\QuranSurah;
use App\Trait\QuranTrait;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Copies the Quran from alquran.cloud into the database: Arabic text with audio,
 * and the Bangla and English translations. Everything is downloaded before anything
 * is replaced, so a failed download leaves the stored data as it was.
 */
class QuranImporter
{
    use QuranTrait;

    private const EDITIONS = ['ar.alafasy', 'bn.bengali', 'en.asad'];

    /**
     * Replace all surahs and ayahs. Returns how many ayahs were stored.
     */
    public function importAll(): int
    {
        [$arabic, $bangla, $english] = array_map(fn (string $edition): array => $this->request("quran/{$edition}")['surahs'], self::EDITIONS);

        if (count($arabic) !== 114 || count($bangla) !== 114 || count($english) !== 114) {
            throw new RuntimeException('The Quran download was incomplete. Nothing was changed.');
        }

        return DB::transaction(function () use ($arabic, $bangla, $english): int {
            $total = 0;

            foreach ($arabic as $index => $surah) {
                $total += $this->store($surah, $bangla[$index]['ayahs'], $english[$index]['ayahs']);
            }

            return $total;
        });
    }

    /**
     * Replace one surah and its ayahs. Returns how many ayahs were stored.
     */
    public function importSurah(int $number): int
    {
        [$arabic, $bangla, $english] = $this->request("surah/{$number}/editions/".implode(',', self::EDITIONS));

        return DB::transaction(fn (): int => $this->store($arabic, $bangla['ayahs'], $english['ayahs']));
    }

    /**
     * @param  array<string, mixed>  $surah
     * @param  list<array<string, mixed>>  $bangla
     * @param  list<array<string, mixed>>  $english
     */
    private function store(array $surah, array $bangla, array $english): int
    {
        $number = $surah['number'];
        $count = count($surah['ayahs']);

        if (! $count || count($bangla) !== $count || count($english) !== $count) {
            throw new RuntimeException("The download for surah {$number} was incomplete. Nothing was changed.");
        }

        // Updated in place, so the surah IDs the app uses stay the same.
        $model = QuranSurah::firstWhere('number', $number) ?? new QuranSurah;
        $model->forceFill([
            'number' => $number,
            'number_of_ayahs' => $count,
            'revelation_type' => $surah['revelationType'],
            'name_in_ar' => $surah['name'],
            'name_in_en' => $surah['englishName'],
            'name_in_bn' => $this->surah_name_bangla[$number]['name'],
            'translate_in_bn' => $this->surah_name_bangla[$number]['translation_name'],
            'translate_in_en' => $surah['englishNameTranslation'],
        ])->save();

        QuranAyah::where('surah_number', $number)->delete();

        $rows = [];

        foreach ($surah['ayahs'] as $index => $ayah) {
            $rows[] = [
                'surah_number' => $number,
                'number' => $ayah['number'],
                'number_in_surah' => $ayah['numberInSurah'],
                'juz' => $ayah['juz'],
                'manzil' => $ayah['manzil'],
                'page' => $ayah['page'],
                'ruku' => $ayah['ruku'],
                'hizb_quarter' => $ayah['hizbQuarter'],
                'sajda' => json_encode($ayah['sajda']),
                'text_in_ar' => $ayah['text'],
                'text_in_bn' => $bangla[$index]['text'],
                'text_in_en' => $english[$index]['text'],
                'audio_in_ar' => $ayah['audio'] ?? null,
                'audio_in_ar_secondary' => $ayah['audioSecondary'][0] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            QuranAyah::insert($chunk);
        }

        return $count;
    }

    /**
     * @return array<mixed>
     */
    private function request(string $path): array
    {
        try {
            $response = Http::timeout(120)->get("https://api.alquran.cloud/v1/{$path}");
        } catch (ConnectionException) {
            throw new RuntimeException('Could not connect to alquran.cloud.');
        }

        if (! $response->successful() || ! is_array($response->json('data'))) {
            throw new RuntimeException('alquran.cloud returned an error (HTTP '.$response->status().').');
        }

        return $response->json('data');
    }
}
