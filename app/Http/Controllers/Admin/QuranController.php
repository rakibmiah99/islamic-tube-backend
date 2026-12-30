<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\QuranAyahRequest;
use App\Http\Requests\Admin\QuranSurahRequest;
use App\Models\QuranAyah;
use App\Models\QuranSurah;
use App\Utils\QuranImporter;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class QuranController extends Controller
{
    /** Audio is only fetched by the server from here; any other link is opened by the browser. */
    private const AUDIO_HOST = 'cdn.islamic.network';

    public function surahs(Request $request): View
    {
        $search = $request->string('search')->trim()->value();
        $type = $request->string('type')->value();

        $surahs = QuranSurah::orderBy('number')
            ->when($type !== '', fn ($query) => $query->where('revelation_type', $type))
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                if (ctype_digit($search)) {
                    $query->where('number', (int) $search);

                    return;
                }

                foreach (['name_in_bn', 'name_in_en', 'name_in_ar', 'translate_in_bn', 'translate_in_en'] as $column) {
                    $query->orWhereLike($column, "%{$search}%");
                }
            }))
            ->get();

        return view('admin.quran.surahs', [
            'surahs' => $surahs,
            'search' => $search,
            'type' => $type,
            'surahCount' => QuranSurah::count(),
            'ayahCount' => QuranAyah::count(),
        ]);
    }

    public function show(QuranSurah $surah): View
    {
        return view('admin.quran.surah', [
            'surah' => $surah,
            'ayahs' => $surah->quran_ayahs,
            'allSurahs' => QuranSurah::orderBy('number')->get(),
        ]);
    }

    public function editSurah(QuranSurah $surah): View
    {
        return view('admin.quran.edit-surah', ['surah' => $surah]);
    }

    public function updateSurah(QuranSurahRequest $request, QuranSurah $surah): RedirectResponse
    {
        $surah->forceFill($request->validated())->save();

        return redirect()->route('admin.quran.surahs.show', $surah->id)->with('success', 'Surah updated.');
    }

    public function paras(): View
    {
        $paras = QuranAyah::selectRaw('juz, count(*) as total, min(number) as first_number, max(number) as last_number')
            ->groupBy('juz')
            ->orderBy('juz')
            ->get();

        return view('admin.quran.paras', [
            'paras' => $paras,
            'edges' => QuranAyah::whereIn('number', $paras->pluck('first_number')->merge($paras->pluck('last_number')))->get()->keyBy('number'),
            'surahNames' => QuranSurah::pluck('name_in_bn', 'number'),
        ]);
    }

    public function ayahs(Request $request): View
    {
        $search = $request->string('search')->trim()->value();
        $surahNumber = $request->integer('surah') ?: null;
        $juz = $request->integer('juz') ?: null;
        $sajda = $request->boolean('sajda');

        $ayahs = QuranAyah::orderBy('number')
            ->when($surahNumber, fn ($query) => $query->where('surah_number', $surahNumber))
            ->when($juz, fn ($query) => $query->where('juz', $juz))
            // The column holds JSON: "false", or details of the prostration.
            ->when($sajda, fn ($query) => $query->whereRaw("cast(sajda as text) <> 'false'"))
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                foreach (['text_in_bn', 'text_in_en', 'text_in_ar'] as $column) {
                    $query->orWhereLike($column, "%{$search}%");
                }
            }))
            ->paginate(20)
            ->withQueryString();

        return view('admin.quran.ayahs', [
            'ayahs' => $ayahs,
            'surahs' => QuranSurah::orderBy('number')->get()->keyBy('number'),
            'search' => $search,
            'surahNumber' => $surahNumber,
            'juz' => $juz,
            'sajda' => $sajda,
        ]);
    }

    public function editAyah(QuranAyah $ayah): View
    {
        return view('admin.quran.edit-ayah', [
            'ayah' => $ayah,
            'surah' => QuranSurah::where('number', $ayah->surah_number)->firstOrFail(),
        ]);
    }

    public function updateAyah(QuranAyahRequest $request, QuranAyah $ayah): RedirectResponse
    {
        $ayah->forceFill($request->validated())->save();
        $surah = QuranSurah::where('number', $ayah->surah_number)->firstOrFail();

        return redirect()
            ->to(route('admin.quran.surahs.show', $surah->id)."#ayah-{$ayah->number_in_surah}")
            ->with('success', "Ayah {$ayah->number_in_surah} updated.");
    }

    /**
     * The audio lives on another site, where browsers ignore the "download" attribute,
     * so it is passed through here to give it a readable file name.
     */
    public function downloadAudio(QuranAyah $ayah): Response
    {
        $urls = array_filter([$ayah->audio_in_ar, $ayah->audio_in_ar_secondary]);
        abort_unless($urls, 404);

        $surah = QuranSurah::where('number', $ayah->surah_number)->firstOrFail();
        $filename = Str::slug($surah->name_in_en)."-ayat-no-{$ayah->number_in_surah}.mp3";

        foreach ($urls as $url) {
            if (parse_url($url, PHP_URL_HOST) !== self::AUDIO_HOST) {
                return redirect()->away($url);
            }

            try {
                $audio = Http::timeout(60)->withoutRedirecting()->get($url);
            } catch (ConnectionException) {
                continue;
            }

            if ($audio->ok()) {
                return response()->streamDownload(fn () => print $audio->body(), $filename, ['Content-Type' => 'audio/mpeg']);
            }
        }

        return back()->with('error', 'The audio could not be downloaded. Please try again.');
    }

    public function importAll(QuranImporter $importer): RedirectResponse
    {
        set_time_limit(600);

        try {
            $count = $importer->importAll();
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Quran imported: {$count} ayahs.");
    }

    public function syncSurah(QuranSurah $surah, QuranImporter $importer): RedirectResponse
    {
        set_time_limit(300);

        try {
            $count = $importer->importSurah((int) $surah->number);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "{$surah->name_in_bn} synced: {$count} ayahs.");
    }
}
