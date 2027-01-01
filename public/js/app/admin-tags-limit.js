/*
 * Character limit and live counter for the shared meta keywords (tags) field.
 *
 * The saved value is the keywords joined with ", ". The combined length of
 * the committed tags plus the text being typed must not pass maxLength.
 * Typing and pasting stop at the limit; existing longer values are shown as
 * they are (the server rule then explains why they cannot be saved unchanged).
 */
window.jmorTagsLimit = function (el, initialComponent, maxLength) {
    // Use Alpine's own data proxy for this element. The `this` passed from
    // x-init can be stale because the tags input script loads asynchronously
    // (x-load), so its methods are only on the live proxy.
    const component = (window.Alpine && typeof window.Alpine.$data === 'function')
        ? window.Alpine.$data(el)
        : initialComponent;

    if (component.__jmorTagsLimited) {
        return;
    }

    component.__jmorTagsLimited = true;

    const tagList = () => (Array.isArray(component.state) ? component.state : []);
    const joined = (tags) => tags.join(', ');
    const usedByTags = (tags) => joined(tags).length + (tags.length > 0 ? 2 : 0);
    const remaining = (tags) => Math.max(0, maxLength - usedByTags(tags));

    const counter = document.createElement('div');
    counter.className = 'fi-fo-tags-counter';
    el.appendChild(counter);

    const update = () => {
        // A Livewire re-render (for example after Save) removes nodes that are
        // not in the server HTML, so put the counter back when needed.
        const root = component.$el && component.$el.isConnected ? component.$el : el;

        if (counter.parentElement !== root) {
            root.appendChild(counter);
        }

        const tags = tagList();
        const used = usedByTags(tags) + (component.newTag || '').length;
        counter.textContent = used + ' / ' + maxLength + ' characters';
        counter.classList.toggle('fi-fo-tags-counter-over', used > maxLength);
    };

    const attach = () => {
        component.__jmorTagsUpdate = update;

        // The tags input component script loads asynchronously (x-load), so
        // its methods may not exist yet when x-init runs.
        if (typeof component.createTag !== 'function') {
            window.setTimeout(attach, 25);

            return;
        }

        const originalCreateTag = component.createTag.bind(component);

        component.createTag = function () {
            const tags = tagList();
            const raw = (this.newTag || '').trim();

            if (raw === '') {
                originalCreateTag();
                update();

                return;
            }

            const nextTags = tags.includes(raw) ? tags : [...tags, raw];

            if (joined(nextTags).length > maxLength) {
                const room = remaining(tags);

                if (room <= 0) {
                    this.newTag = '';
                    update();

                    return;
                }

                this.newTag = raw.slice(0, room);
            }

            originalCreateTag();
            update();
        };

        component.$watch('newTag', (value) => {
            const room = remaining(tagList());

            if ((value || '').length > room) {
                component.newTag = (value || '').slice(0, room);
            }

            update();
        });

        component.$watch('state', update, { deep: true });

        update();
    };

    attach();
};

/*
 * Livewire re-renders (failed validation, tag changes) remove the counter
 * node because it is not part of the server HTML. Put it back after a morph.
 */
window.jmorTagsRefresh = function () {
    if (!window.Alpine || typeof window.Alpine.$data !== 'function') {
        return;
    }

    document.querySelectorAll('.fi-fo-tags-input [x-load-src]').forEach((el) => {
        const data = window.Alpine.$data(el);

        if (data && typeof data.__jmorTagsUpdate === 'function') {
            data.__jmorTagsUpdate();
        }
    });
};

document.addEventListener('livewire:init', () => {
    if (window.Livewire && typeof window.Livewire.hook === 'function') {
        window.Livewire.hook('morphed', () => {
            window.setTimeout(window.jmorTagsRefresh, 0);
        });
    }
});
