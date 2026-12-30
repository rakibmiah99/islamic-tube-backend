@extends('admin.layouts.app')

@section('title', $surah->name_in_bn)

@include('admin.quran.styles')

@section('content')
<div class="row page-title align-items-center">
    <div class="col-md-7">
        <h4 class="mb-1 mt-0">{{ $surah->number }}. {{ $surah->name_in_bn }} <span class="ml-2" lang="ar" dir="rtl">{{ $surah->name_in_ar }}</span></h4>
        <p class="text-muted mb-0">{{ $surah->translate_in_bn }} · {{ $surah->revelation_type === 'Meccan' ? 'Makki' : 'Madani' }} · {{ $surah->number_of_ayahs }} ayah</p>
    </div>
    <div class="col-md-5 text-md-right mt-3 mt-md-0">
        <a href="{{ route('admin.quran.surahs.index') }}" class="btn btn-light">All Surahs</a>
        <a href="{{ route('admin.quran.surahs.edit', $surah->id) }}" class="btn btn-primary">Edit Surah</a>
    </div>
</div>

@include('admin.partials.alerts')

<div class="card">
    <div class="card-body d-flex flex-wrap align-items-center justify-content-between">
        <div class="d-flex align-items-center">
            @php($previous = $allSurahs->firstWhere('number', $surah->number - 1))
            @php($next = $allSurahs->firstWhere('number', $surah->number + 1))
            <a href="{{ $previous ? route('admin.quran.surahs.show', $previous->id) : '#' }}" class="btn btn-light mr-2 {{ $previous ? '' : 'disabled' }}">&laquo; Previous</a>
            <select class="form-control w-auto" aria-label="Go to surah" onchange="location.href = this.value">
                @foreach ($allSurahs as $option)
                    <option value="{{ route('admin.quran.surahs.show', $option->id) }}" @selected($option->id === $surah->id)>{{ $option->number }}. {{ $option->name_in_bn }}</option>
                @endforeach
            </select>
            <a href="{{ $next ? route('admin.quran.surahs.show', $next->id) : '#' }}" class="btn btn-light ml-2 {{ $next ? '' : 'disabled' }}">Next &raquo;</a>
        </div>
        <div class="d-flex align-items-center mt-2 mt-lg-0">
            <label class="mb-0 mr-3"><input type="checkbox" class="js-toggle mr-1" value="hide-bangla" checked> বাংলা</label>
            <label class="mb-0 mr-3"><input type="checkbox" class="js-toggle mr-1" value="hide-english" checked> English</label>
            <button type="button" class="btn btn-success mr-2 js-play-all">Play All</button>
            <button type="button" class="btn btn-outline-secondary js-stop">Stop</button>
        </div>
    </div>
</div>

<div id="ayah-list">
    @forelse ($ayahs as $ayah)
        @include('admin.quran.ayah')
    @empty
        <div class="alert alert-info">No ayahs stored for this surah. Sync it from the surah list.</div>
    @endforelse
</div>
@endsection

@include('admin.quran.player')
