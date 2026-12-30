@extends('admin.layouts.app')

@section('title', 'Video Comments')

@section('content')
<div class="row page-title align-items-center">
    <div class="col-sm-9">
        <h4 class="mb-1 mt-0">Comments</h4>
        <p class="text-muted mb-0">{{ $video->title }}</p>
    </div>
    <div class="col-sm-3 text-sm-right mt-3 mt-sm-0">
        <a href="{{ route('admin.videos.index') }}" class="btn btn-light">Back to Videos</a>
    </div>
</div>

@include('admin.partials.alerts')

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Comment</th>
                        <th>Date</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($comments as $comment)
                        <tr>
                            <td class="text-nowrap">{{ $comment->user?->name ?? 'Unknown' }}</td>
                            <td>{{ $comment->body }}</td>
                            <td class="text-nowrap">{{ $comment->created_at }}</td>
                            <td class="text-right">
                                <form action="{{ route('admin.videos.comments.destroy', [$video->id, $comment->id]) }}" method="POST"
                                    onsubmit="return confirm('Delete this comment?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted">No comments yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">{{ $comments->links() }}</div>
    </div>
</div>
@endsection
