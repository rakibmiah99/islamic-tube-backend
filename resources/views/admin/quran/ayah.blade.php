@php($sajdaAyah = $ayah->sajda !== null && json_decode($ayah->sajda, true) !== false)
@php($audio = $ayah->audio_in_ar ?? $ayah->audio_in_ar_secondary)

<div class="card ayah-card" id="ayah-{{ $ayah->number_in_surah }}" @if ($audio) data-audio="{{ $audio }}" @endif>
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
            <div>
                <span class="badge badge-primary mr-1">{{ $label ?? $ayah->surah_number.':'.$ayah->number_in_surah }}</span>
                <span class="badge badge-light mr-1">Para {{ $ayah->juz }}</span>
                <span class="badge badge-light mr-1">Page {{ $ayah->page }}</span>
                @if ($sajdaAyah)
                    <span class="badge badge-warning">Sajdah</span>
                @endif
            </div>
            <div>
                @if ($audio)
                    <button type="button" class="btn btn-sm btn-success js-play">Play</button>
                    <a href="{{ route('admin.quran.ayahs.download', $ayah->id) }}" class="btn btn-sm btn-info">Download</a>
                @endif
                <button type="button" class="btn btn-sm btn-light js-copy">Copy</button>
                <a href="{{ route('admin.quran.ayahs.edit', $ayah->id) }}" class="btn btn-sm btn-primary">Edit</a>
            </div>
        </div>
        <p class="quran-arabic mb-2" lang="ar">{{ $ayah->text_in_ar }}</p>
        <p class="quran-translation text-bangla mb-1">{{ $ayah->text_in_bn }}</p>
        <p class="quran-translation text-english text-muted mb-0">{{ $ayah->text_in_en }}</p>
    </div>
</div>
