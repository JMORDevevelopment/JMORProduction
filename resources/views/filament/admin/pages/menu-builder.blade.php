<x-filament-panels::page>
    <div class="menu-builder-card">
        <div class="menu-builder-header">
            <label for="menu-builder-group-select" class="sr-only">Menu group</label>
            <select id="menu-builder-group-select" class="menu-builder-group-select"
                    wire:model.live="group_id">
                @foreach ($menuGroups as $groupOption)
                    <option value="{{ $groupOption->id }}" @selected((int) $group_id === (int) $groupOption->id)>{{ $groupOption->title }}</option>
                @endforeach
            </select>

            <div class="menu-builder-title-row">
                <h2 class="menu-builder-title">{{ $groupName }} menu items</h2>

                <div class="menu-builder-actions">
                    @if ($tree->isNotEmpty())
                        <button type="button" class="menu-builder-text-btn" data-menu-expand-all>Expand all</button>
                        <button type="button" class="menu-builder-text-btn" data-menu-collapse-all>Collapse all</button>
                    @endif

                    @if ($canCreate)
                        <button type="button" class="menu-builder-add-btn"
                                wire:click="mountAction('createTopLevel')"
                                title="Add a top-level item to {{ $groupName }}">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg>
                            Add New
                        </button>
                    @endif
                </div>
            </div>
        </div>

        @if ($tree->isEmpty())
            <div class="menu-builder-empty">
                <p>No items in this menu group yet.</p>
                @if ($canCreate)
                    <button type="button" class="menu-builder-add-btn"
                            wire:click="mountAction('createTopLevel')">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg>
                        Add the first item
                    </button>
                @endif
            </div>
        @else
            <div class="menu-builder-tree" id="menu-builder-tree" data-max-depth="{{ $maxDepth }}">
                <div class="menu-tree-list" data-parent-id="0">
                    @foreach ($tree as $node)
                        @include('filament.admin.pages.partials.tree-item', [
                            'item' => $node['item'],
                            'children' => $node['children'],
                            'depth' => 0,
                        ])
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    @push('scripts')
        <script>
            (function () {
                const GROUP = 'menu-builder';
                const MOVE_KEYS = ['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'];

                function getRoot() {
                    return document.getElementById('menu-builder-tree');
                }

                function setExpanded(node, expanded) {
                    node.dataset.expanded = expanded ? '1' : '0';
                    node.classList.toggle('is-expanded', expanded);
                    const toggle = node.querySelector(':scope > .menu-tree-row .menu-tree-toggle');
                    if (toggle) {
                        const title = (toggle.getAttribute('aria-label') || '').replace(/^(Collapse|Expand) /, '');
                        toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                        toggle.setAttribute('aria-label', (expanded ? 'Collapse ' : 'Expand ') + title);
                    }
                    const list = node.querySelector(':scope > .menu-tree-children');
                    if (list) {
                        list.style.maxHeight = expanded ? '' : '0px';
                    }
                }

                function subtreeHeight(draggedNode) {
                    let height = 0;
                    const base = parseInt(draggedNode.dataset.depth || '0', 10);
                    draggedNode.querySelectorAll('[data-depth]').forEach((n) => {
                        height = Math.max(height, parseInt(n.dataset.depth || '0', 10) - base);
                    });
                    return height;
                }

                function childNodes(list) {
                    return Array.from(list.children).filter((el) => el.classList && el.classList.contains('menu-tree-node'));
                }

                function livewireComponent(root) {
                    const pageEl = root.closest('[wire\\:id]');
                    return window.Livewire && pageEl ? window.Livewire.find(pageEl.getAttribute('wire:id')) : null;
                }

                function focusHandle(root, itemId) {
                    const handle = root.querySelector('.menu-tree-node[data-item-id="' + itemId + '"] > .menu-tree-row .menu-tree-handle');
                    if (handle) handle.focus({ preventScroll: true });
                }

                /**
                 * Send one move to the server. A rejected move is rolled back by
                 * the normal re-render; ask for a fresh render as a safety net.
                 */
                function sendMove(root, itemId, parentId, position) {
                    const component = livewireComponent(root);
                    if (!component) return;

                    let result;
                    try {
                        result = component.call('moveItem', itemId, parentId, position);
                    } catch (e) {
                        return;
                    }

                    const refresh = () => {
                        if (component.$wire && typeof component.$wire.$refresh === 'function') {
                            component.$wire.$refresh();
                        }
                    };

                    if (result && typeof result.then === 'function') {
                        result.then((ok) => {
                            if (ok === false) refresh();
                            focusHandle(root, itemId);
                        }).catch(refresh);
                    } else {
                        focusHandle(root, itemId);
                    }
                }

                function highlightDrop(root, list) {
                    const active = root._menuActiveDrop || null;
                    if (active === list) return;
                    if (active) active.classList.remove('menu-tree-drop-active');
                    root._menuActiveDrop = list || null;
                    if (list) list.classList.add('menu-tree-drop-active');
                }

                function clearDrop(root) {
                    highlightDrop(root, null);
                    root.classList.remove('is-dragging');
                }

                function initialiseList(root, list) {
                    const maxDepth = parseInt(root.dataset.maxDepth || '2', 10);

                    return new window.Sortable(list, {
                        group: GROUP,
                        draggable: '.menu-tree-node',
                        handle: '.menu-tree-handle:not(.menu-tree-handle-disabled)',
                        ghostClass: 'menu-tree-ghost',
                        chosenClass: 'menu-tree-dragging',
                        animation: 150,
                        // The "12px below a row belongs to its children" behaviour
                        // made drop targets ambiguous, so nesting needs the zone.
                        emptyInsertThreshold: 0,
                        fallbackOnBody: true,
                        swapThreshold: 0.65,
                        onStart: () => {
                            root.classList.add('is-dragging');
                        },
                        onMove: (evt) => {
                            const dragged = evt.dragged;
                            const related = evt.related;
                            const toList = evt.to;

                            if (!dragged || !toList) return true;

                            // Never drop an item into itself or into its own subtree.
                            const relatedNode = related ? related.closest('.menu-tree-node') : null;
                            if (relatedNode && (relatedNode === dragged || dragged.contains(relatedNode))) {
                                highlightDrop(root, null);
                                return false;
                            }

                            const owner = toList.dataset.parentId === '0' ? null : toList.closest('.menu-tree-node');
                            const dropDepth = owner ? parseInt(owner.dataset.depth || '0', 10) + 1 : 0;

                            if (dropDepth + subtreeHeight(dragged) > maxDepth) {
                                highlightDrop(root, null);
                                return false;
                            }

                            highlightDrop(root, toList);

                            return true;
                        },
                        onEnd: (evt) => {
                            const dragged = evt.item;
                            const toList = evt.to;
                            clearDrop(root);

                            if (!dragged || !toList) return;
                            if (evt.from === evt.to && evt.oldIndex === evt.newIndex) return;

                            const itemId = parseInt(dragged.dataset.itemId || '0', 10);
                            if (!itemId) return;

                            const newParentId = parseInt(toList.dataset.parentId || '0', 10) || 0;
                            const newPosition = Math.max(0, childNodes(toList).indexOf(dragged));

                            sendMove(root, itemId, newParentId, newPosition);
                        },
                    });
                }

                /** Create only the missing Sortable instances (cheap, safe after morphs). */
                function ensureSortables(root) {
                    if (!root || !window.Sortable) return;

                    root.querySelectorAll('.menu-tree-list').forEach((list) => {
                        if (!list.sortable) {
                            list.sortable = initialiseList(root, list);
                        }
                    });
                }

                /** Keyboard fallback: same server method and validation as a drop. */
                function keyboardMove(root, node, key) {
                    const itemId = parseInt(node.dataset.itemId || '0', 10);
                    const parentId = parseInt(node.dataset.parentId || '0', 10) || 0;
                    const list = node.parentElement;
                    const siblings = childNodes(list);
                    const index = siblings.indexOf(node);

                    if (!itemId || index < 0) return;

                    if (key === 'ArrowUp' && index > 0) {
                        sendMove(root, itemId, parentId, index - 1);

                        return;
                    }

                    if (key === 'ArrowDown' && index < siblings.length - 1) {
                        sendMove(root, itemId, parentId, index + 1);

                        return;
                    }

                    if (key === 'ArrowRight') {
                        const previous = siblings[index - 1];

                        if (!previous) return;

                        const targetId = parseInt(previous.dataset.itemId || '0', 10);
                        const appendAt = previous.querySelectorAll(':scope > .menu-tree-children > .menu-tree-node').length;

                        sendMove(root, itemId, targetId, appendAt);

                        return;
                    }

                    if (key === 'ArrowLeft' && parentId !== 0) {
                        const parentNode = list.closest('.menu-tree-node');

                        if (!parentNode) return;

                        const grandParentId = parseInt(parentNode.dataset.parentId || '0', 10) || 0;
                        const parentIndex = childNodes(parentNode.parentElement).indexOf(parentNode);

                        sendMove(root, itemId, grandParentId, parentIndex + 1);
                    }
                }

                function wireEvents(root) {
                    if (!root || root.dataset.menuBuilderWired) return;

                    root.dataset.menuBuilderWired = '1';

                    root.addEventListener('click', (event) => {
                        const toggle = event.target.closest('[data-menu-toggle]');
                        if (!toggle) return;
                        const node = toggle.closest('.menu-tree-node');
                        if (node) setExpanded(node, node.dataset.expanded !== '1');
                    });

                    root.addEventListener('keydown', (event) => {
                        if (!MOVE_KEYS.includes(event.key)) return;

                        const handle = event.target.closest('.menu-tree-handle:not(.menu-tree-handle-disabled)');
                        if (!handle) return;

                        const node = handle.closest('.menu-tree-node');
                        if (!node) return;

                        event.preventDefault();
                        keyboardMove(root, node, event.key);
                    });

                    // A re-render can replace list elements. Create their instances
                    // before Sortable receives the press that starts the drag.
                    ['pointerdown', 'mousedown'].forEach((name) => {
                        root.addEventListener(name, () => ensureSortables(root), true);
                    });

                    document.querySelectorAll('[data-menu-expand-all]').forEach((btn) => {
                        btn.addEventListener('click', () => {
                            root.querySelectorAll('.menu-tree-node.has-children').forEach((n) => setExpanded(n, true));
                        });
                    });
                    document.querySelectorAll('[data-menu-collapse-all]').forEach((btn) => {
                        btn.addEventListener('click', () => {
                            root.querySelectorAll('.menu-tree-node.has-children').forEach((n) => setExpanded(n, false));
                        });
                    });
                }

                function boot() {
                    const root = getRoot();
                    if (!root) return;

                    wireEvents(root);
                    ensureSortables(root);
                }

                let pending = null;

                function scheduleBoot() {
                    if (pending) return;
                    pending = setTimeout(() => {
                        pending = null;
                        boot();
                    }, 30);
                }

                document.addEventListener('DOMContentLoaded', boot);
                document.addEventListener('livewire:navigated', boot);

                if (window.Livewire && typeof window.Livewire.hook === 'function') {
                    window.Livewire.hook('morph', scheduleBoot);
                }

                boot();
            })();
        </script>
    @endpush
</x-filament-panels::page>
