@extends('admin.layouts.app')

@section('title', 'Categories')

@section('content')
<div class="row page-title align-items-center">
    <div class="col-sm-8">
        <h4 class="mb-1 mt-0">Categories</h4>
    </div>
    <div class="col-sm-4 text-sm-right mt-3 mt-sm-0">
        <a href="{{ route('admin.categories.create') }}" class="btn btn-primary">Add Category</a>
    </div>
</div>

@include('admin.partials.alerts')

@error('parent_id')
    <div class="alert alert-danger" role="alert">{{ $message }}</div>
@enderror

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover table-nowrap mb-0">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Slug</th>
                        <th>Parent Category</th>
                        <th>Position</th>
                        <th>Videos</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td style="padding-left: {{ 0.75 + $category->depth * 1.75 }}rem">
                                @if ($category->depth)
                                    <span class="text-muted mr-1">└</span>
                                    {{ $category->name }}
                                @else
                                    <strong>{{ $category->name }}</strong>
                                @endif
                            </td>
                            <td>{{ $category->slug }}</td>
                            <td>
                                <form action="{{ route('admin.categories.parent', $category) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    @php($blocked = $category->selfAndDescendantIds($categories))
                                    <select name="parent_id" class="form-control form-control-sm" onchange="this.form.submit()"
                                        aria-label="Parent of {{ $category->name }}">
                                        <option value="">None (top level)</option>
                                        @foreach ($categories->except($blocked) as $option)
                                            <option value="{{ $option->id }}" @selected($category->parent_id === $option->id)>{{ str_repeat('— ', $option->depth) }}{{ $option->name }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </td>
                            <td>{{ $category->position }}</td>
                            <td>{{ collect($category->selfAndDescendantIds($categories))->sum(fn ($id) => $videoTotals[$id] ?? 0) }}</td>
                            <td class="text-right">
                                <a href="{{ route('admin.videos.index', ['category' => $category->id]) }}" class="btn btn-sm btn-info">Videos</a>
                                <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-primary">Edit</a>
                                <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Delete this category?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted">No categories yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
