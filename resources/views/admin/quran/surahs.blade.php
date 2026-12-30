@extends('admin.layouts.app')

@section('title', 'Surah List')

@section('content')
<div class="row page-title align-items-center">
    <div class="col-sm-8">
        <h4 class="mb-1 mt-0">Surah List</h4>
        <p class="text-muted mb-0">{{ $surahCount }} surah, {{ number_format($ayahCount) }} ayah stored</p>
    </div>
    <div class="col-sm-4 text-sm-right mt-3 mt-sm-0">
        <form action="{{ route('admin.quran.import') }}" method="POST"
            onsubmit="if (@js($surahCount > 0) && !confirm('Re-import everything? Your edits to surahs and ayahs will be replaced.')) return false; var button = this.querySelector('button'); button.disabled = true; button.textContent = 'Importing, please wait...';">
            @csrf
            <button type="submit" class="btn btn-success">{{ $surahCount ? 'Re-import All' : 'Import Quran' }}</button>
        </form>
    </div>
</div>

@include('admin.partials.alerts')

<div class="card">
    <div class="card-body">
        <form action="{{ route('admin.quran.surahs.index') }}" method="GET" class="form-row mb-3">
            <div class="col-md-6 mb-2 mb-md-0">
                <input type="search" name="search" value="{{ $search }}" class="form-control" placeholder="Search by name or surah number" aria-label="Search surah">
            </div>
            <div class="col-md-3 mb-2 mb-md-0">
                <select name="type" class="form-control" aria-label="Revelation type" onchange="this.form.submit()">
                    <option value="">Makki and Madani</option>
                    <option value="Meccan" @selected($type === 'Meccan')>Makki</option>
                    <option value="Medinan" @selected($type === 'Medinan')>Madani</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary">Search</button>
                @if ($search !== '' || $type !== '')
                    <a href="{{ route('admin.quran.surahs.index') }}" class="btn btn-light">Clear</a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Surah</th>
                        <th class="text-right">Arabic</th>
                        <th>Type</th>
                        <th>Ayahs</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($surahs as $surah)
                        <tr>
                            <td>{{ $surah->number }}</td>
                            <td>
                                <a href="{{ route('admin.quran.surahs.show', $surah->id) }}" class="font-weight-bold">{{ $surah->name_in_bn }}</a>
                                <div class="text-muted font-size-13">{{ $surah->translate_in_bn }} · {{ $surah->name_in_en }}</div>
                            </td>
                            <td class="text-right font-size-18" lang="ar" dir="rtl">{{ $surah->name_in_ar }}</td>
                            <td>
                                <span class="badge badge-{{ $surah->revelation_type === 'Meccan' ? 'info' : 'success' }}">{{ $surah->revelation_type === 'Meccan' ? 'Makki' : 'Madani' }}</span>
                            </td>
                            <td>{{ $surah->number_of_ayahs }}</td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('admin.quran.surahs.show', $surah->id) }}" class="btn btn-sm btn-primary">Read</a>
                                <a href="{{ route('admin.quran.surahs.edit', $surah->id) }}" class="btn btn-sm btn-light">Edit</a>
                                <form action="{{ route('admin.quran.surahs.sync', $surah->id) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Sync this surah? Your edits to it will be replaced.')">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-info">Sync</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted">
                                {{ $surahCount ? 'No surah matches your search.' : 'No Quran data yet. Use Import Quran to download it.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
