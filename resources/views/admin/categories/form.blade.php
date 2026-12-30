@extends('admin.layouts.app')

@section('title', $category->exists ? 'Edit Category' : 'Add Category')

@section('content')
<div class="row page-title">
    <div class="col-12">
        <h4 class="mb-1 mt-0">{{ $category->exists ? 'Edit Category' : 'Add Category' }}</h4>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <form action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" method="POST">
                    @csrf
                    @if ($category->exists)
                        @method('PUT')
                    @endif

                    <div class="form-group">
                        <label for="parent_id">Parent Category</label>
                        <select id="parent_id" name="parent_id" class="form-control @error('parent_id') is-invalid @enderror">
                            <option value="">None (top level)</option>
                            @foreach ($parents as $parent)
                                <option value="{{ $parent->id }}" @selected((int) old('parent_id', $category->parent_id) === $parent->id)>{{ str_repeat('— ', $parent->depth) }}{{ $parent->name }}</option>
                            @endforeach
                        </select>
                        @error('parent_id')
                            <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    @foreach ([
                        'name' => ['label' => 'Name', 'type' => 'text', 'hint' => null],
                        'slug' => ['label' => 'Slug', 'type' => 'text', 'hint' => 'Leave blank to build it from the name.'],
                        'position' => ['label' => 'Position', 'type' => 'number', 'hint' => 'Order among categories with the same parent. Leave blank when adding to put it last.'],
                    ] as $field => $input)
                        <div class="form-group">
                            <label for="{{ $field }}">{{ $input['label'] }}</label>
                            <input type="{{ $input['type'] }}" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $category->$field) }}"
                                class="form-control @error($field) is-invalid @enderror" @required($field === 'name')
                                @if ($input['type'] === 'number') min="0" @endif>
                            @error($field)
                                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                            @enderror
                            @if ($input['hint'])
                                <small class="form-text text-muted">{{ $input['hint'] }}</small>
                            @endif
                        </div>
                    @endforeach

                    <button type="submit" class="btn btn-primary">Save</button>
                    <a href="{{ route('admin.categories.index') }}" class="btn btn-light">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
