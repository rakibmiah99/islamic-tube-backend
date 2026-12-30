@extends('admin.layouts.app')

@section('title', 'Para List')

@section('content')
<div class="row page-title">
    <div class="col-12">
        <h4 class="mb-1 mt-0">Para (Juz) List</h4>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Para</th>
                        <th>Starts</th>
                        <th>Ends</th>
                        <th>Ayahs</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($paras as $para)
                        @php($first = $edges[$para->first_number])
                        @php($last = $edges[$para->last_number])
                        <tr>
                            <td>{{ $para->juz }}</td>
                            <td>{{ $surahNames[$first->surah_number] ?? $first->surah_number }} : {{ $first->number_in_surah }}</td>
                            <td>{{ $surahNames[$last->surah_number] ?? $last->surah_number }} : {{ $last->number_in_surah }}</td>
                            <td>{{ $para->total }}</td>
                            <td class="text-right">
                                <a href="{{ route('admin.quran.ayahs.index', ['juz' => $para->juz]) }}" class="btn btn-sm btn-primary">Read</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted">No Quran data yet. Import it from the Surah List.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
