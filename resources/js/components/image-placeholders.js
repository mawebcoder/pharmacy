/**
 * Clears the placeholder (dominant colour or ThumbHash) behind an image once the photo has loaded (x-media::picture
 * marks such images with data-placeholder). A photo contained in a wider well (product cards) would otherwise show
 * coloured bars beside it. Covers images already loaded when this runs and those added later (wire:navigate, morphs).
 * A Livewire morph (next page of a list) puts the server's placeholder style back on images that loaded long ago and
 * will not fire load again, so each updated image is cleared once more.
 */
function clear(image) {
    image.style.removeProperty('background-color');
    image.style.removeProperty('background-image');
    image.style.removeProperty('background-size');
    image.removeAttribute('data-placeholder');
}

function clearLoaded(root = document) {
    root.querySelectorAll('img[data-placeholder]').forEach((image) => image.complete && image.naturalWidth > 0 && clear(image));
}

export default function imagePlaceholders() {
    // Load events do not bubble, so listen while they go down (capture).
    document.addEventListener('load', (event) => event.target instanceof HTMLImageElement && event.target.hasAttribute('data-placeholder') && clear(event.target), true);
    clearLoaded();
    document.addEventListener('livewire:navigated', () => clearLoaded());
    document.addEventListener('livewire:init', () => {
        window.Livewire.hook('morph.updated', ({ el }) => {
            if (el instanceof HTMLImageElement && el.hasAttribute('data-placeholder') && el.complete && el.naturalWidth > 0) {
                clear(el);
            }
        });
    });
}
