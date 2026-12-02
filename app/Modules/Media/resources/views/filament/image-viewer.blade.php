{{--
    Full-screen viewer for the admin image upload fields (owner, 2026-12-02): a click on a saved image, or on its
    "open" icon, shows the original over the whole window instead of opening a new tab. Esc, the close button or a
    click outside the image closes it. Inline styles: the admin has no custom theme to build utility classes.
--}}
<style>
    .filepond--item:has(.filepond--open-icon) .filepond--file { cursor: zoom-in; }
    .filepond--item:has(.filepond--open-icon) .filepond--file :is(button, a) { cursor: pointer; }
</style>

<script data-navigate-once>
    (() => {
        if (window.hutanaImageViewer) {
            return;
        }

        window.hutanaImageViewer = true;

        let viewer = null;

        const close = () => {
            viewer?.remove();
            viewer = null;
            document.documentElement.style.overflow = '';
        };

        const open = (url, downloadUrl) => {
            close();

            viewer = document.createElement('div');
            viewer.setAttribute('role', 'dialog');
            viewer.setAttribute('aria-modal', 'true');
            viewer.style.cssText = 'position:fixed;inset:0;z-index:100;display:flex;align-items:center;justify-content:center;padding:3.5rem 1rem 1rem;background:rgb(3 7 18 / 0.92);cursor:zoom-out';

            const image = document.createElement('img');
            image.src = url;
            image.alt = '';
            image.style.cssText = 'max-width:100%;max-height:100%;object-fit:contain;cursor:default;background:repeating-conic-gradient(#e5e7eb 0 25%, #fff 0 50%) 50% / 20px 20px';

            // An SVG logo often has no size of its own and would show at 300×150; it fills the height instead.
            if (new URL(url, location.href).pathname.toLowerCase().endsWith('.svg')) {
                image.style.height = '100%';
                image.style.width = 'auto';
            }
            viewer.append(image);

            const toolbar = document.createElement('div');
            toolbar.style.cssText = 'position:absolute;top:0.75rem;inset-inline-end:0.75rem;display:flex;gap:0.5rem';
            const buttonStyle = 'display:inline-flex;align-items:center;justify-content:center;height:2.25rem;padding:0 0.875rem;border-radius:0.5rem;background:rgb(255 255 255 / 0.12);color:#fff;font:inherit;font-size:0.875rem;text-decoration:none;border:0;cursor:pointer';

            if (downloadUrl) {
                const download = document.createElement('a');
                download.href = downloadUrl;
                download.textContent = 'دانلود';
                download.style.cssText = buttonStyle;
                toolbar.append(download);
            }

            const closeButton = document.createElement('button');
            closeButton.type = 'button';
            closeButton.textContent = 'بستن';
            closeButton.style.cssText = buttonStyle;
            closeButton.addEventListener('click', close);
            toolbar.append(closeButton);
            viewer.append(toolbar);

            viewer.addEventListener('click', (event) => {
                if (event.target === viewer) {
                    close();
                }
            });

            document.documentElement.style.overflow = 'hidden';
            document.body.append(viewer);
            closeButton.focus();
        };

        document.addEventListener('keydown', (event) => {
            if (viewer && event.key === 'Escape') {
                event.stopPropagation();
                close();
            }
        }, true);

        document.addEventListener('click', (event) => {
            const item = event.target.closest?.('.filepond--item');
            const link = item?.querySelector('.filepond--open-icon');

            if (! link) {
                return;
            }

            // Remove, edit, download and the other item buttons keep their own job; only the open icon and the image do this.
            const control = event.target.closest('button, a');

            if (control && control !== link) {
                return;
            }

            event.preventDefault();
            event.stopPropagation();
            open(link.href, item.querySelector('.filepond--download-icon')?.href);
        }, true);

        document.addEventListener('livewire:navigating', close);
    })();
</script>
