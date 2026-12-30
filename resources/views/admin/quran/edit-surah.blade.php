@extends('admin.layouts.app')

@section('title', 'Edit Surah')

@section('content')
<div class="row page-title">
    <div class="col-12">
        <h4 class="mb-1 mt-0">Edit Surah {{ $surah->number }}</h4>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <form action="{{ route('admin.quran.surahs.update', $surah->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    @foreach (['name_in_bn' => 'Name (Bangla)', 'translate_in_bn' => 'Meaning (Bangla)', 'name_in_en' => 'Name (English)', 'translate_in_en' => 'Meaning (English)', 'name_in_ar' => 'Name (Arabic)'] as $field => $label)
                        <div class="form-group">
                            <label for="{{ $field }}">{{ $label }}</label>
                            <input type="text" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $surah->$field) }}" class="form-control @error($field) is-invalid @enderror">
                            @error($field)
                                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                            @enderror
                        </div>
                    @endforeach

                    <div class="form-group">
                        <label for="revelation_type">Type</label>
                        <select id="revelation_type" name="revelation_type" class="form-control">
                            <option value="Meccan" @selected(old('revelation_type', $surah->revelation_type) === 'Meccan')>Makki</option>
                            <option value="Medinan" @selected(old('revelation_type', $surah->revelation_type) === 'Medinan')>Madani</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary">Save</button>
                    <a href="{{ route('admin.quran.surahs.show', $surah->id) }}" class="btn btn-light">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
