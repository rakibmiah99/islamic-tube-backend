@extends('admin.layouts.app')

@section('title', 'Edit Video')

@section('content')
<div class="row page-title">
    <div class="col-12">
        <h4 class="mb-1 mt-0">Edit Video</h4>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <form action="{{ route('admin.videos.update', $video->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    @foreach ([
                        'title' => ['label' => 'Title', 'type' => 'text'],
                        'slug' => ['label' => 'Slug', 'type' => 'text'],
                        'thumbnail' => ['label' => 'Thumbnail URL', 'type' => 'url'],
                        'published_at' => ['label' => 'Published', 'type' => 'datetime-local'],
                        'description' => ['label' => 'Short Description', 'type' => 'text'],
                        'long_description' => ['label' => 'Long Description', 'type' => 'textarea'],
                    ] as $field => $input)
                        @php($value = old($field, $field === 'published_at' && $video->published_at ? date('Y-m-d\TH:i', strtotime($video->published_at)) : $video->$field))
                        <div class="form-group">
                            <label for="{{ $field }}">{{ $input['label'] }}</label>
                            @if ($input['type'] === 'textarea')
                                <textarea id="{{ $field }}" name="{{ $field }}" rows="6" class="form-control @error($field) is-invalid @enderror">{{ $value }}</textarea>
                            @else
                                <input type="{{ $input['type'] }}" id="{{ $field }}" name="{{ $field }}" value="{{ $value }}"
                                    class="form-control @error($field) is-invalid @enderror">
                            @endif
                            @error($field)
                                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                            @enderror
                        </div>
                    @endforeach

                    <div class="form-group">
                        <label class="d-block">Category</label>
                        @include('admin.partials.category-select', ['selected' => (int) old('category_id', $video->category_id) ?: null])
                    </div>

                    <div class="form-group">
                        <label for="youtube_channel_id">Channel</label>
                        <select id="youtube_channel_id" name="youtube_channel_id" class="form-control @error('youtube_channel_id') is-invalid @enderror">
                            <option value="">No channel</option>
                            @foreach ($channels as $channel)
                                <option value="{{ $channel->id }}" @selected((int) old('youtube_channel_id', $video->youtube_channel_id) === $channel->id)>{{ $channel->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary">Save</button>
                    <a href="{{ route('admin.videos.index') }}" class="btn btn-light">Cancel</a>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <img src="{{ $video->thumbnail }}" alt="" class="card-img-top">
        </div>
    </div>
</div>
@endsection
