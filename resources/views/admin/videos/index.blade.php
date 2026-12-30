@extends('admin.layouts.app')

@section('title', 'Videos')

@section('content')
<div class="row page-title align-items-center">
    <div class="col-8">
        <h4 class="mb-1 mt-0">Videos</h4>
        <p class="text-muted mb-0">{{ number_format($videos->total()) }} video(s)</p>
    </div>
    <div class="col-4 text-right">
        <button type="button" class="btn btn-success" data-toggle="modal" data-target="#import-modal">Import</button>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form action="{{ route('admin.videos.index') }}" method="GET" class="form-row align-items-end">
            <div class="col-md-6 col-xl-3 mb-2 mb-xl-0">
                <label for="search">Title</label>
                <input type="search" id="search" name="search" value="{{ $search }}" class="form-control" placeholder="Search by title">
            </div>
            <div class="col-md-6 col-xl-2 mb-2 mb-xl-0">
                <label for="channel-filter">Channel</label>
                <select id="channel-filter" name="channel" class="form-control" onchange="this.form.submit()">
                    <option value="">All channels</option>
                    @foreach ($channels as $channel)
                        <option value="{{ $channel->id }}" @selected($channelId === $channel->id)>{{ $channel->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 col-xl-3 mb-2 mb-xl-0">
                <label for="playlist-filter">Playlist</label>
                <select id="playlist-filter" name="playlist" class="form-control" onchange="this.form.submit()">
                    <option value="">All playlists</option>
                    @foreach ($playlists as $playlist)
                        <option value="{{ $playlist->id }}" @selected($playlistId === $playlist->id)>{{ $playlist->title ?? $playlist->playlist_id }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 col-xl-2 mb-2 mb-xl-0">
                <label for="category-filter">Category</label>
                <select id="category-filter" name="category" class="form-control" onchange="this.form.submit()">
                    <option value="">All categories</option>
                    <option value="none" @selected($filter === 'none')>No category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($filter === (string) $category->id)>{{ str_repeat('— ', $category->depth) }}{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-xl-2 text-nowrap">
                <button type="submit" class="btn btn-primary">Search</button>
                @if ($search !== '' || $filter !== '' || $channelId || $playlistId)
                    <a href="{{ route('admin.videos.index') }}" class="btn btn-light">Clear</a>
                @endif
            </div>
        </form>
    </div>
</div>

@include('admin.partials.alerts')

@include('admin.videos.import-modal')
@include('admin.videos.play-modal')

@error('category_id')
    <div class="alert alert-danger" role="alert">{{ $message }}</div>
@enderror

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Thumbnail</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Watches</th>
                        <th>Published</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($videos as $video)
                        <tr>
                            <td><img src="{{ $video->thumbnail_sm ?? $video->thumbnail }}" alt="" width="100" class="rounded" loading="lazy"></td>
                            <td>
                                @if ($video->provider === 'youtube' && $video->video_id)
                                    <a href="https://www.youtube.com/watch?v={{ $video->video_id }}" target="_blank" rel="noopener">{{ $video->title }}</a>
                                @else
                                    {{ $video->title }}
                                @endif
                                @if ($video->is_hidden)
                                    <span class="badge badge-warning ml-1">Hidden</span>
                                @endif
                            </td>
                            <td>
                                <form action="{{ route('admin.videos.category', $video->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    @include('admin.partials.category-select', ['selected' => $video->category_id === null ? null : (int) $video->category_id, 'autoSubmit' => true])
                                </form>
                            </td>
                            <td>{{ number_format((int) $video->watch_counts_sum_watch_count) }}</td>
                            <td class="text-nowrap">{{ $video->published_at }}</td>
                            <td>@include('admin.videos.actions')</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted">No videos found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">{{ $videos->links() }}</div>
    </div>
</div>
@endsection
