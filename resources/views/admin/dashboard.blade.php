@extends('admin.layouts.app')

@section('content')
<div class="row page-title">
    <div class="col-12">
        <h4 class="mb-1 mt-0">Dashboard</h4>
    </div>
</div>

<div class="row">
    @foreach ($stats as $label => $stat)
        <div class="col-md-6 col-xl-3">
            <div class="card">
                <div class="card-body p-0">
                    <div class="media p-3">
                        <div class="media-body">
                            <span class="text-muted text-uppercase font-size-12 font-weight-bold">{{ $label }}</span>
                            <h2 class="mb-0">{{ number_format($stat['value']) }}</h2>
                        </div>
                        <div class="align-self-center">
                            <i data-feather="{{ $stat['icon'] }}" class="icon-dual icon-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mt-0 mb-3">Latest Videos</h5>
                <div class="table-responsive">
                    <table class="table table-hover table-nowrap mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Title</th>
                                <th>Provider</th>
                                <th>Watches</th>
                                <th>Published</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($latestVideos as $video)
                                <tr>
                                    <td>{{ $video->id }}</td>
                                    <td>{{ str($video->title)->limit(70) }}</td>
                                    <td>{{ $video->provider }}</td>
                                    <td>{{ number_format((int) $video->watch_counts_sum_watch_count) }}</td>
                                    <td>{{ $video->published_at }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">No videos yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
