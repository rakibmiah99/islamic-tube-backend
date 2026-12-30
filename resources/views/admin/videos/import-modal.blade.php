<div class="modal fade" id="import-modal" tabindex="-1" role="dialog" aria-labelledby="import-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form action="{{ route('admin.videos.import') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="import-modal-title">Import Video</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="youtube_url">YouTube Video Link</label>
                    <input type="text" id="youtube_url" name="youtube_url" value="{{ old('youtube_url') }}" required
                        placeholder="https://www.youtube.com/watch?v=..." class="form-control @error('youtube_url') is-invalid @enderror">
                    @error('youtube_url')
                        <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>
                <div class="form-group mb-0">
                    <label class="d-block">Category</label>
                    @include('admin.partials.category-select', ['selected' => (int) old('category_id', $filter) ?: null])
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Import</button>
            </div>
        </form>
    </div>
</div>

@error('youtube_url')
    @push('scripts')
        <script>
            jQuery('#import-modal').modal('show');
        </script>
    @endpush
@enderror
