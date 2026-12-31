/* Local travel-photo fallback; keeps cards and detail pages stable if a file is missing. */
(() => {
  'use strict';
  const applyFallback = (image) => {
    if (!(image instanceof HTMLImageElement) || !image.dataset.fallbackSrc
      || image.dataset.fallbackApplied === 'true' || !image.complete || image.naturalWidth > 0) return;
    image.dataset.fallbackApplied = 'true';
    image.src = image.dataset.fallbackSrc;
    image.classList.add('is-image-fallback');
  };

  document.addEventListener('error', (event) => applyFallback(event.target), true);

  // Catch a very fast local 404 that may have completed before this deferred script ran.
  document.querySelectorAll('img[data-fallback-src]').forEach(applyFallback);
})();
