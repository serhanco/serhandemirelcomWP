/*
 * Project media: start a YouTube or Vimeo video only when it is clicked,
 * and show gallery images full screen with keyboard and swipe navigation.
 * No libraries.
 */
(function () {
    'use strict';

    var i18n = window.sdMedia || { close: 'Close', prev: 'Previous image', next: 'Next image' };

    // --- Videos: replace the cover with the player on click ---
    document.addEventListener('click', function (e) {
        var cover = e.target.closest && e.target.closest('.sd-video__cover');
        if (!cover) { return; }
        var box = cover.closest('[data-sd-embed]');
        if (!box) { return; }
        e.preventDefault();
        var frame = document.createElement('iframe');
        frame.src = box.getAttribute('data-sd-embed');
        frame.title = box.getAttribute('data-sd-title') || '';
        frame.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen';
        frame.allowFullscreen = true;
        frame.className = 'sd-video__frame';
        box.innerHTML = '';
        box.appendChild(frame);
        frame.focus();
    });

    // --- Image viewer ---
    var links = [];
    var index = 0;
    var dialog = null;
    var img = null;
    var caption = null;
    var opener = null;

    function build() {
        dialog = document.createElement('dialog');
        dialog.className = 'sd-lightbox';
        dialog.setAttribute('aria-label', '');
        dialog.innerHTML =
            '<figure class="sd-lightbox__figure"><img class="sd-lightbox__img" alt=""><figcaption class="sd-lightbox__caption"></figcaption></figure>' +
            '<button type="button" class="sd-lightbox__btn sd-lightbox__close"><span aria-hidden="true">&times;</span></button>' +
            '<button type="button" class="sd-lightbox__btn sd-lightbox__prev"><span aria-hidden="true">&larr;</span></button>' +
            '<button type="button" class="sd-lightbox__btn sd-lightbox__next"><span aria-hidden="true">&rarr;</span></button>';
        document.body.appendChild(dialog);
        img = dialog.querySelector('.sd-lightbox__img');
        caption = dialog.querySelector('.sd-lightbox__caption');
        dialog.querySelector('.sd-lightbox__close').setAttribute('aria-label', i18n.close);
        dialog.querySelector('.sd-lightbox__prev').setAttribute('aria-label', i18n.prev);
        dialog.querySelector('.sd-lightbox__next').setAttribute('aria-label', i18n.next);
        dialog.querySelector('.sd-lightbox__close').addEventListener('click', close);
        dialog.querySelector('.sd-lightbox__prev').addEventListener('click', function () { show(index - 1); });
        dialog.querySelector('.sd-lightbox__next').addEventListener('click', function () { show(index + 1); });
        dialog.addEventListener('click', function (e) { if (e.target === dialog) { close(); } });
        dialog.addEventListener('close', function () { document.body.style.overflow = ''; if (opener) { opener.focus(); } });
        dialog.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowLeft') { show(index - 1); }
            if (e.key === 'ArrowRight') { show(index + 1); }
        });
        var startX = null;
        dialog.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; }, { passive: true });
        dialog.addEventListener('touchend', function (e) {
            if (startX === null) { return; }
            var dx = e.changedTouches[0].clientX - startX;
            if (Math.abs(dx) > 40) { show(index + (dx < 0 ? 1 : -1)); }
            startX = null;
        });
    }

    function show(i) {
        index = (i + links.length) % links.length;
        var link = links[index];
        var thumb = link.querySelector('img');
        img.src = link.getAttribute('href');
        img.alt = thumb ? thumb.getAttribute('alt') : '';
        caption.textContent = link.getAttribute('data-caption') || '';
        caption.hidden = !caption.textContent;
        var many = links.length > 1;
        dialog.querySelector('.sd-lightbox__prev').hidden = !many;
        dialog.querySelector('.sd-lightbox__next').hidden = !many;
    }

    function close() {
        if (dialog && dialog.open) { dialog.close(); }
    }

    document.addEventListener('click', function (e) {
        var link = e.target.closest && e.target.closest('[data-sd-lightbox]');
        if (!link || typeof HTMLDialogElement === 'undefined') { return; }
        e.preventDefault();
        var group = link.getAttribute('data-sd-lightbox');
        links = Array.prototype.slice.call(document.querySelectorAll('[data-sd-lightbox="' + group + '"]'));
        opener = link;
        if (!dialog) { build(); }
        show(links.indexOf(link));
        dialog.showModal();
        document.body.style.overflow = 'hidden';
    });
})();
