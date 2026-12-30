@push('scripts')
    <script>
        (function () {
            var audio = new Audio(), current = null, continuous = false;
            var cards = Array.prototype.slice.call(document.querySelectorAll('.ayah-card[data-audio]'));

            function reset() {
                if (current) {
                    current.classList.remove('playing');
                    current.querySelector('.js-play').textContent = 'Play';
                }
                current = null;
            }

            function play(card) {
                reset();
                current = card;
                card.classList.add('playing');
                card.querySelector('.js-play').textContent = 'Pause';
                audio.src = card.dataset.audio;
                audio.play();
            }

            function stop() {
                continuous = false;
                audio.pause();
                reset();
            }

            audio.addEventListener('ended', function () {
                var next = continuous && cards[cards.indexOf(current) + 1];
                if (next) {
                    play(next);
                    next.scrollIntoView({ behavior: 'smooth', block: 'center' });
                } else {
                    stop();
                }
            });

            document.addEventListener('click', function (event) {
                var card = event.target.closest('.ayah-card');

                if (event.target.closest('.js-play')) {
                    var same = card === current;
                    stop();
                    if (!same) {
                        play(card);
                    }
                } else if (event.target.closest('.js-play-all')) {
                    stop();
                    if (cards.length) {
                        continuous = true;
                        play(cards[0]);
                    }
                } else if (event.target.closest('.js-stop')) {
                    stop();
                } else if (event.target.closest('.js-copy')) {
                    var text = Array.prototype.map.call(card.querySelectorAll('.quran-arabic, .quran-translation'), function (line) {
                        return line.textContent;
                    }).join('\n');
                    var button = event.target.closest('.js-copy');
                    navigator.clipboard.writeText(text).then(function () {
                        button.textContent = 'Copied';
                        setTimeout(function () { button.textContent = 'Copy'; }, 1500);
                    });
                }
            });

            document.querySelectorAll('.js-toggle').forEach(function (checkbox) {
                checkbox.addEventListener('change', function () {
                    document.getElementById('ayah-list').classList.toggle(checkbox.value, !checkbox.checked);
                });
            });
        })();
    </script>
@endpush
