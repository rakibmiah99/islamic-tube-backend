@extends('admin.layouts.app')

@section('title', 'Edit Ayah')

@include('admin.quran.styles')

@section('content')
<div class="row page-title">
    <div class="col-12">
        <h4 class="mb-1 mt-0">Edit Ayah: {{ $surah->name_in_bn }} {{ $surah->number }}:{{ $ayah->number_in_surah }}</h4>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form action="{{ route('admin.quran.ayahs.update', $ayah->id) }}" method="POST">
            @csrf
            @method('PUT')

            @foreach (['text_in_ar' => 'Arabic', 'text_in_bn' => 'Bangla', 'text_in_en' => 'English'] as $field => $label)
                <div class="form-group">
                    <label for="{{ $field }}">{{ $label }}</label>
                    <textarea id="{{ $field }}" name="{{ $field }}" rows="4" class="form-control @if ($field === 'text_in_ar') quran-arabic @endif @error($field) is-invalid @enderror">{{ old($field, $ayah->$field) }}</textarea>
                    @error($field)
                        <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>
            @endforeach

            <div class="form-group">
                <label for="audio_in_ar">Audio URL (Arabic)</label>
                <input type="url" id="audio_in_ar" name="audio_in_ar" value="{{ old('audio_in_ar', $ayah->audio_in_ar) }}" class="form-control @error('audio_in_ar') is-invalid @enderror">
                @error('audio_in_ar')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                @enderror
            </div>

            <button type="submit" class="btn btn-primary">Save</button>
            <a href="{{ route('admin.quran.surahs.show', $surah->id) }}#ayah-{{ $ayah->number_in_surah }}" class="btn btn-light">Cancel</a>
        </form>
    </div>
</div>
@endsection
