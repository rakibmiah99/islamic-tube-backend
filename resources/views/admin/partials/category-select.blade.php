<select name="category_id" class="form-control form-control-sm d-inline-block w-auto align-middle" aria-label="Category"
    @if ($autoSubmit ?? false) onchange="this.form.submit()" @endif>
    <option value="">No category</option>
    @foreach ($categories as $category)
        <option value="{{ $category->id }}" @selected(($selected ?? null) === $category->id)>{{ str_repeat('— ', $category->depth) }}{{ $category->name }}</option>
    @endforeach
</select>
