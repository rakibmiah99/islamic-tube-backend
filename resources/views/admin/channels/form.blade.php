@extends('admin.layouts.app')

@section('title', $channel->exists ? 'Edit Channel' : 'Create Channel')

@section('content')
<div class="row page-title">
    <div class="col-12">
        <h4 class="mb-1 mt-0">{{ $channel->exists ? 'Edit Channel' : 'Create Channel' }}</h4>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <form action="{{ $channel->exists ? route('admin.channels.update', $channel) : route('admin.channels.store') }}" method="POST">
                    @csrf
                    @if ($channel->exists)
                        @method('PUT')
                    @endif

                    @foreach ([
                        'name' => ['label' => 'Name', 'type' => 'text'],
                        'description' => ['label' => 'Description', 'type' => 'textarea'],
                        'thumbnail' => ['label' => 'Logo URL (square image)', 'type' => 'url'],
                        'banner' => ['label' => 'Banner URL (wide image)', 'type' => 'url'],
                    ] as $field => $input)
                        <div class="form-group">
                            <label for="{{ $field }}">{{ $input['label'] }}</label>
                            @if ($input['type'] === 'textarea')
                                <textarea id="{{ $field }}" name="{{ $field }}" rows="4" class="form-control @error($field) is-invalid @enderror">{{ old($field, $channel->$field) }}</textarea>
                            @else
                                <input type="{{ $input['type'] }}" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $channel->$field) }}"
                                    class="form-control @error($field) is-invalid @enderror">
                            @endif
                            @error($field)
                                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                            @enderror
                        </div>
                    @endforeach

                    <button type="submit" class="btn btn-primary">Save</button>
                    <a href="{{ route('admin.channels.index') }}" class="btn btn-light">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
