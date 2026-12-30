@extends('admin.layouts.app')

@section('title', $channel->name.' Playlists')

@section('content')
<div class="row page-title align-items-center">
    <div class="col-sm-8">
        <h4 class="mb-1 mt-0">{{ $channel->name }}</h4>
        <p class="text-muted mb-0">{{ $channel->channel_id }}</p>
    </div>
    <div class="col-sm-4 text-sm-right mt-3 mt-sm-0">
        <a href="{{ route('admin.youtube.index') }}" class="btn btn-light">Back to Channels</a>
        <form action="{{ route('admin.youtube.channels.sync', $channel) }}" method="POST" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-primary">Sync Playlists</button>
        </form>
    </div>
</div>

@include('admin.partials.alerts')

@error('category_id')
    <div class="alert alert-danger" role="alert">{{ $message }}</div>
@enderror

<div class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="card-title m-0">Playlists ({{ $pendingCount }} pending)</h5>
            @if ($pendingCount)
                <form action="{{ route('admin.youtube.channels.import-pending', $channel) }}" method="POST">
                    @csrf
                    @include('admin.partials.category-select', ['selected' => null])
                    <button type="submit" class="btn btn-success">Import Next {{ min($pendingCount, 5) }}</button>
                </form>
            @endif
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-nowrap mb-0">
                <thead>
                    <tr>
                        <th>Playlist</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($playlists as $playlist)
                        <tr>
                            <td><a href="https://www.youtube.com/playlist?list={{ $playlist->playlist_id }}" target="_blank" rel="noopener">{{ $playlist->title ?? $playlist->playlist_id }}</a></td>
                            <td>
                                <span class="badge badge-{{ $playlist->is_finished ? 'success' : 'warning' }}">{{ $playlist->is_finished ? 'Imported' : 'Pending' }}</span>
                            </td>
                            <td class="text-right">
                                <a href="{{ route('admin.youtube.playlists.show', $playlist) }}" class="btn btn-sm btn-light">Preview</a>
                                <form action="{{ route('admin.youtube.playlists.import', $playlist) }}" method="POST" class="d-inline">
                                    @csrf
                                    @include('admin.partials.category-select', ['selected' => $playlist->category_id])
                                    <button type="submit" class="btn btn-sm btn-primary">Import Videos</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center text-muted">No playlists yet. Use Sync Playlists to fetch them.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">{{ $playlists->links() }}</div>
    </div>
</div>
@endsection
