<div class="modal fade" id="play-modal" tabindex="-1" role="dialog" aria-labelledby="play-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="play-modal-title"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body p-0">
                <div class="embed-responsive embed-responsive-16by9">
                    <iframe class="embed-responsive-item" title="YouTube video player" allowfullscreen
                        allow="autoplay; encrypted-media; picture-in-picture; fullscreen" referrerpolicy="strict-origin-when-cross-origin"></iframe>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        jQuery('#play-modal')
            .on('show.bs.modal', function (event) {
                var button = jQuery(event.relatedTarget);

                jQuery('#play-modal-title').text(button.data('title'));
                jQuery(this).find('iframe').attr('src', 'https://www.youtube.com/embed/' + encodeURIComponent(button.data('video')) + '?autoplay=1&rel=0');
            })
            // Removing the address is what stops the video.
            .on('hidden.bs.modal', function () {
                jQuery(this).find('iframe').removeAttr('src');
            });
    </script>
@endpush
