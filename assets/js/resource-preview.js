(function () {
    'use strict';
    document.querySelectorAll('.tib-resource-preview').forEach(function (figure) {
        var image = figure.querySelector('img');
        var fallback = figure.querySelector('figcaption');
        if (!image || !fallback) { return; }
        function unavailable() {
            image.hidden = true;
            fallback.hidden = false;
        }
        image.addEventListener('error', unavailable, { once: true });
        if (image.complete && image.naturalWidth === 0) { unavailable(); }
    });
}());
