@extends('admin.layouts.app')

@section('title', 'Ayah Search')

@include('admin.quran.styles')

@section('content')
<div class="row page-title">
    <div class="col-12">
        <h4 class="mb-1 mt-0">Ayah Search</h4>
        <p class="text-muted mb-0">{{ number_format($ayahs->total()) }} ayah</p>
    </div>
</div>

@include('admin.partials.alerts')

<div class="card">
    <div class="card-body">
        <form action="{{ route('admin.quran.ayahs.index') }}" method="GET" class="form-row align-items-center">
            <div class="col-lg-4 mb-2 mb-lg-0">
                <input type="search" name="search" value="{{ $search }}" class="form-control" placeholder="Search Bangla, English or Arabic text" aria-label="Search ayah text">
            </div>
            <div class="col-md-4 col-lg-3 mb-2 mb-lg-0">
                <select name="surah" class="form-control" aria-label="Surah" onchange="this.form.submit()">
                    <option value="">All surahs</option>
                    @foreach ($surahs as $surah)
                        <option value="{{ $surah->number }}" @selected($surahNumber === (int) $surah->number)>{{ $surah->number }}. {{ $surah->name_in_bn }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 col-lg-2 mb-2 mb-lg-0">
                <select name="juz" class="form-control" aria-label="Para" onchange="this.form.submit()">
                    <option value="">All paras</option>
                    @foreach (range(1, 30) as $number)
                        <option value="{{ $number }}" @selected($juz === $number)>Para {{ $number }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 col-lg-1 mb-2 mb-md-0">
                <label class="mb-0 text-nowrap"><input type="checkbox" name="sajda" value="1" class="mr-1" @checked($sajda) onchange="this.form.submit()"> Sajdah</label>
            </div>
            <div class="col-md-3 col-lg-2 text-nowrap">
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="{{ route('admin.quran.ayahs.index') }}" class="btn btn-light">Clear</a>
            </div>
        </form>
    </div>
</div>

<div id="ayah-list">
    @forelse ($ayahs as $ayah)
        @include('admin.quran.ayah', ['label' => ($surahs[$ayah->surah_number]->name_in_bn ?? $ayah->surah_number).' : '.$ayah->number_in_surah])
    @empty
        <div class="alert alert-info">No ayah found.</div>
    @endforelse
</div>

{{ $ayahs->links() }}
@endsection

@include('admin.quran.player')
