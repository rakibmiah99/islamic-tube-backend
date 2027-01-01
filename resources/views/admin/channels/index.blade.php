@extends('admin.layouts.app')

@section('title', 'Channels')

@section('content')
<div class="row page-title align-items-center">
    <div class="col-sm-8">
        <h4 class="mb-1 mt-0">Channels</h4>
        <p class="text-muted mb-0">YouTube channels are added from YouTube Import. Channels created here get their videos from the Videos page.</p>
    </div>
    <div class="col-sm-4 text-sm-right mt-3 mt-sm-0">
        <a href="{{ route('admin.channels.create') }}" class="btn btn-primary">Create Channel</a>
    </div>
</div>

@include('admin.partials.alerts')

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover table-nowrap mb-0">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Type</th>
                        <th>Videos</th>
                        <th>Subscribers</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($channels as $channel)
                        <tr>
                            <td>
                                @if ($channel->thumbnail)
                                    <img src="{{ $channel->thumbnail }}" alt="" width="32" height="32" class="rounded-circle mr-2">
                                @endif
                                {{ $channel->name }}
                            </td>
                            <td><span class="badge badge-{{ $channel->isCustom() ? 'success' : 'danger' }}">{{ $channel->isCustom() ? 'Own' : 'YouTube' }}</span></td>
                            <td>{{ number_format($channel->videos_count) }}</td>
                            <td>{{ number_format($channel->subscribers_count) }}</td>
                            <td class="text-right">
                                <a href="{{ route('admin.videos.index', ['channel' => $channel->id]) }}" class="btn btn-sm btn-info">Videos</a>
                                @if ($channel->isCustom())
                                    <a href="{{ route('admin.channels.edit', $channel) }}" class="btn btn-sm btn-primary">Edit</a>
                                    <form action="{{ route('admin.channels.destroy', $channel) }}" method="POST" class="d-inline"
                                        onsubmit="return confirm('Delete this channel? Its videos are kept, its subscribers are lost.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                @endif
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
