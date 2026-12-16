/**
 * Our Media upload element
 * @param {HTMLElement} framework The parent framework element
 */
declare var wp, jQuery;

/**
 * Escapes a string for usage within HTML
 */
const escapeHTML = (value: unknown): string => String(value ?? '').replace(/[&<>"']/g, (character) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
}[character] as string));

/**
 * Converts a list of attachment ids to the stored format, a comma separated list with a trailing comma
 */
const formatIds = (ids: string[]): string => {
    const filtered = ids.filter((id) => id !== '');
    return filtered.length ? filtered.join(',') + ',' : '';
};

const parseIds = (value: string): string[] => value.split(',').map((id) => id.trim()).filter((id) => id !== '');

/**
 * Opens a media frame, while keeping the scroll position of the page.
 * 
 * WordPress locks scrolling by hiding the overflow of the body, which has a height of 100%. If anything else has set 
 * an overflow on the html element, the page collapses to the height of the window and jumps to the top. 
 * In that case, the html element is locked instead. Nothing is altered if the page doesn't move.
 */
const openFrame = (frame: any) => {
    const { scrollX, scrollY } = window;
    const root = document.documentElement;
    const body = document.body;
    const overflows = [root.style.overflow, body.style.overflow];
    let closed = false;

    const hasMoved = () => Math.abs(window.scrollY - scrollY) > 1;
    const restore = () => window.scrollTo({ left: scrollX, top: scrollY, behavior: 'instant' });
    const keepPosition = () => {
        if (closed || ! hasMoved()) {
            return;
        }

        restore();

        if (hasMoved()) {
            root.style.overflow = 'hidden';
            body.style.overflow = 'visible';
            restore();
        }
    };

    frame.once('close', () => {
        closed = true;
        [root.style.overflow, body.style.overflow] = overflows;

        if (hasMoved()) {
            restore();
        }
    });

    frame.open();
    keepPosition();
    requestAnimationFrame(keepPosition);
};

export const MediaField = (framework: HTMLElement) => {
      
    const uploadWrappers = framework.querySelectorAll('.wpcf-upload-wrapper') as NodeListOf<HTMLElement>;

    uploadWrappers.forEach((uploadWrapper: HTMLElement) => {

        const addMedia = uploadWrapper.querySelector('.wpcf-upload-add') as HTMLElement;
        const addWrap = uploadWrapper.querySelector('.wpcf-single-media.empty') as HTMLElement;
        const button = uploadWrapper.dataset.button;
        // Multiple is rendered as "1" (or "true") by PHP, and as an empty string for single media fields
        const multiple = ! ['', '0', 'false'].includes(uploadWrapper.dataset.multiple ?? '');
        const title = uploadWrapper.dataset.title;
        const type = uploadWrapper.dataset.type;
        const url = uploadWrapper.dataset.url;
        const valueInput = uploadWrapper.querySelector('.wpcf-upload-value')as HTMLInputElement;
        let frame: any;

        if (! addMedia || ! addWrap || ! valueInput) {
            return;
        }

        addMedia.addEventListener('click', (e: Event) => {
            e.preventDefault();

            if (frame) {
                openFrame(frame);
                return;
            }

            frame = wp.media({
                title: title,
                library: {
                    type: type
                },
                button: {
                    text: button
                },
                multiple: multiple
            });

            // WordPress keeps the previous selection when a frame is reopened, which would add earlier (or removed) media again
            frame.on('open', () => frame.state().get('selection').reset());

            frame.on('select', () => {
                const attachments = frame.state().get('selection').toJSON();
                const attachmentIds = multiple ? parseIds(valueInput.value) : [];
                let urlWrapper = '';
                let src: string;

                // Single media fields replace the current media
                if (! multiple) {
                    (uploadWrapper.querySelectorAll('.wpcf-single-media:not(.empty)') as NodeListOf<HTMLElement>).forEach((media) => media.remove());
                }

                attachments.forEach((attachment: any) => {
                    attachmentIds.push(String(attachment.id));

                    src = attachment.type === 'image' && attachment.sizes ? 
                        (attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : (attachment.sizes.full ? attachment.sizes.full.url : attachment.url)) :
                        (attachment.type === 'image' ? attachment.url : attachment.icon);

                    if (url) {
                        urlWrapper = '<div class="wpcf-media-url"><i class="material-icons">link</i><input type="text" value="' + escapeHTML(attachment.url) + '"></div>';
                    }

                    addWrap.insertAdjacentHTML('beforebegin', '<div class="wpcf-single-media type-' + escapeHTML(type) + '" data-id="' + escapeHTML(attachment.id) + '"><img src="' + escapeHTML(src) + '" />' + urlWrapper + '<a href="#" class="wpcf-upload-remove"><i class="material-icons">clear</i></a></div>');
                });

                valueInput.value = formatIds(attachmentIds);
            });

            openFrame(frame);
        });

        uploadWrapper.addEventListener('click', (event: Event) => {
            // The click usually lands on the icon within the remove link, so look for the closest link
            const target = (event.target as HTMLElement).closest('.wpcf-upload-remove');

            if (! target) {
                return;
            }

            event.preventDefault();

            const singleMedia = target.closest('.wpcf-single-media') as HTMLElement;

            if (! singleMedia) {
                return;
            }

            const targetId = singleMedia.dataset.id ?? '';
            const newValues = parseIds(valueInput.value).filter((id) => id !== targetId);

            singleMedia.remove();

            if (!multiple) {
                jQuery(addWrap).fadeIn();
            }

            valueInput.value = formatIds(newValues);
            
        });
    });

    /**
     * Make media items sortable
     */
    jQuery(framework).find('.wpcf-media').sortable({
        placeholder: "wpcf-media-highlight",
        update: function(event: Event, ui: any) {
            const targetElement = event.target as HTMLElement;
            const inputElement = (targetElement.closest('.wpcf-upload-wrapper') as HTMLElement).querySelector('.wpcf-upload-value') as HTMLInputElement;
            const values: string[] = [];
            
            (event.target as HTMLElement).querySelectorAll('.wpcf-single-media:not(.empty)').forEach((node: any) => {
                values.push(node.dataset.id || '');
            });
        
            inputElement.value = formatIds(values);
        }
    });
    
};