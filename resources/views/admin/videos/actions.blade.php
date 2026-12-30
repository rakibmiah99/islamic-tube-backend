@php($isYoutube = $video->provider === 'youtube' && $video->video_id)

<div class="d-flex justify-content-end">
    @if ($isYoutube)
        <button type="button" class="btn btn-sm btn-success mr-1" data-toggle="modal" data-target="#play-modal"
            data-video="{{ $video->video_id }}" data-title="{{ $video->title }}" title="Play" aria-label="Play"><i data-feather="play" class="icon-xs"></i></button>
        <a href="https://www.youtube.com/watch?v={{ $video->video_id }}" target="_blank" rel="noopener"
            class="btn btn-sm btn-light mr-1" title="Watch" aria-label="Watch"><i data-feather="external-link" class="icon-xs"></i></a>
    @endif
    <a href="{{ route('admin.videos.edit', $video->id) }}" class="btn btn-sm btn-primary mr-1" title="Edit" aria-label="Edit"><i data-feather="edit-2" class="icon-xs"></i></a>
    @if ($isYoutube)
        <form action="{{ route('admin.videos.sync', $video->id) }}" method="POST" class="mr-1">
            @csrf
            <button type="submit" class="btn btn-sm btn-info" title="Sync from YouTube" aria-label="Sync from YouTube"><i data-feather="refresh-cw" class="icon-xs"></i></button>
        </form>
    @endif
    <form action="{{ route('admin.videos.visibility', $video->id) }}" method="POST" class="mr-1">
        @csrf
        @method('PATCH')
        <button type="submit" class="btn btn-sm btn-warning" title="{{ $video->is_hidden ? 'Show in app' : 'Hide from app' }}"
            aria-label="{{ $video->is_hidden ? 'Show in app' : 'Hide from app' }}"><i data-feather="{{ $video->is_hidden ? 'eye' : 'eye-off' }}" class="icon-xs"></i></button>
    </form>
    <a href="{{ route('admin.videos.comments', $video->id) }}" class="btn btn-sm btn-secondary mr-1" title="Comments" aria-label="Comments"><i data-feather="message-square" class="icon-xs"></i></a>
    <form action="{{ route('admin.videos.destroy', $video->id) }}" method="POST"
        onsubmit="return confirm('Permanently delete this video with its comments, likes and watch history?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-sm btn-danger" title="Remove" aria-label="Remove"><i data-feather="trash-2" class="icon-xs"></i></button>
    </form>
</div>
