@extends('admin.layouts.app')

@section('title', 'Playlist Preview')

@section('content')
<div class="row page-title">
    <div class="col-12">
        <h4 class="mb-1 mt-0">Playlist Preview</h4>
        <p class="text-muted mb-0">{{ $playlist->title ?? $playlist->playlist_id }}</p>
    </div>
</div>

@include('admin.partials.alerts')

<div class="card">
    <div class="card-body">
        <form action="{{ route('admin.youtube.playlists.import', $playlist) }}" method="POST">
            @csrf
            <span class="mr-2">Import into</span>
            @include('admin.partials.category-select', ['selected' => $playlist->category_id])
            <button type="submit" class="btn btn-sm btn-primary">Import Videos</button>
        </form>
    </div>
</div>

@if ($loadError)
    <div class="alert alert-danger" role="alert">{{ $loadError }}</div>
@endif

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Thumbnail</th>
                        <th>Title</th>
                        <th>Added</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($videos as $video)
                        <tr>
                            <td><img src="{{ $video['thumbnail_sm'] ?? $video['thumbnail'] }}" alt="" width="120" class="rounded"></td>
                            <td><a href="https://www.youtube.com/watch?v={{ $video['video_id'] }}" target="_blank" rel="noopener">{{ $video['title'] }}</a></td>
                            <td class="text-nowrap">{{ $video['published_at'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center text-muted">No public videos to show.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            <a href="{{ route('admin.youtube.channels.playlists', $playlist->youtube_channel_id) }}" class="btn btn-light">Back</a>
            @if ($nextPageToken)
                <a href="{{ route('admin.youtube.playlists.show', [$playlist, 'page_token' => $nextPageToken]) }}" class="btn btn-primary">Next Page</a>
            @endif
        </div>
    </div>
</div>
@endsection
