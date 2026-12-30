@extends('admin.layouts.app')

@section('title', 'YouTube Import')

@section('content')
<div class="row page-title">
    <div class="col-12">
        <h4 class="mb-1 mt-0">YouTube Import</h4>
        <p class="text-muted mb-0">Add a channel, sync its playlists, then open Playlists to import the videos. {{ number_format($videoCount) }} YouTube video(s) stored.</p>
    </div>
</div>

@include('admin.partials.alerts')

<div class="card">
    <div class="card-body">
        <h5 class="card-title mt-0 mb-3">Channels</h5>

        <form action="{{ route('admin.youtube.channels.store') }}" method="POST" class="mb-3">
            @csrf
            <div class="input-group">
                <input type="text" name="channel" value="{{ old('channel') }}" required aria-label="Channel ID or handle"
                    placeholder="Channel ID (UC...) or @handle" class="form-control @error('channel') is-invalid @enderror">
                <div class="input-group-append">
                    <button type="submit" class="btn btn-primary">Add Channel</button>
                </div>
                @error('channel')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                @enderror
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover table-nowrap mb-0">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Channel ID</th>
                        <th>Playlists</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($channels as $channel)
                        <tr>
                            <td>{{ $channel->name }}</td>
                            <td><a href="https://www.youtube.com/channel/{{ $channel->channel_id }}" target="_blank" rel="noopener">{{ $channel->channel_id }}</a></td>
                            <td>{{ $playlistTotals[$channel->id] ?? 0 }}</td>
                            <td>
                                <span class="badge badge-{{ $channel->is_finished ? 'success' : 'warning' }}">{{ $channel->is_finished ? 'Synced' : 'Pending' }}</span>
                            </td>
                            <td class="text-right">
                                <form action="{{ route('admin.youtube.channels.sync', $channel) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-primary">Sync Playlists</button>
                                </form>
                                <a href="{{ route('admin.youtube.channels.playlists', $channel) }}" class="btn btn-sm btn-info">Playlists</a>
                                <form action="{{ route('admin.youtube.channels.destroy', $channel) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Remove this channel and its playlists?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted">No channels yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection
