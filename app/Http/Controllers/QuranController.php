<?php

namespace App\Http\Controllers;

use App\Http\Resources\QuranAyahResource;
use App\Http\Resources\QuranSurahResource;
use App\Models\QuranAyah;
use App\Models\QuranSurah;
use App\Utils\Helper;
use Illuminate\Http\JsonResponse;

class QuranController extends Controller
{
    public function getSurahs()
    {
        $surahs = QuranSurah::orderBy('number', 'asc')->get();

        return Helper::ApiResponse('', QuranSurahResource::collection($surahs));
    }

    /**
     * The paras: where each one starts and ends.
     */
    public function getJuzs(): JsonResponse
    {
        $ranges = QuranAyah::selectRaw('juz, min(number) as first_number, max(number) as last_number, count(*) as total')
            ->groupBy('juz')
            ->orderBy('juz')
            ->get();
        $ayahs = QuranAyah::whereIn('number', $ranges->pluck('first_number')->merge($ranges->pluck('last_number')))
            ->get(['number', 'surah_number', 'number_in_surah'])
            ->keyBy('number');
        $position = fn (int $number): array => $ayahs[$number]->only(['surah_number', 'number_in_surah']);

        return Helper::ApiResponse('', $ranges->map(fn (QuranAyah $range): array => [
            'number' => (int) $range->juz,
            'number_of_ayahs' => (int) $range->total,
            'start' => $position($range->first_number),
            'end' => $position($range->last_number),
        ]));
    }

    public function juzAyahs(int $number): JsonResponse
    {
        return $this->ayahsWhere('juz', $number);
    }

    public function pageAyahs(int $number): JsonResponse
    {
        return $this->ayahsWhere('page', $number);
    }

    private function ayahsWhere(string $column, int $number): JsonResponse
    {
        $ayahs = QuranAyah::where($column, $number)->orderBy('number')->get();

        abort_if($ayahs->isEmpty(), 404, 'data not found');

        return Helper::ApiResponse('', ['ayahs' => QuranAyahResource::collection($ayahs)]);
    }

    public function surahDetails($id)
    {
        $surah = QuranSurah::orderBy('number', 'asc')->findOrFail($id);

        return Helper::ApiResponse('', [
            'surah' => QuranSurahResource::make($surah),
            'ayahs' => QuranAyahResource::collection($surah->quran_ayahs),
        ]);
    }
}
