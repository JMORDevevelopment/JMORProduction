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
                function initMenuBuilderSortables() {
                    const root = document.getElementById('menu-builder-tree');
                    if (!root || !window.Sortable) return;

                    const maxDepth = parseInt(root.dataset.maxDepth || '2', 10);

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

                    root.querySelectorAll('.menu-tree-list').forEach((list) => {
                        if (list.sortable) list.sortable.destroy();

                        list.sortable = new window.Sortable(list, {
                            group: 'menu-builder',
                            draggable: '.menu-tree-node',
                            handle: '.menu-tree-handle:not(.menu-tree-handle-disabled)',
                            ghostClass: 'menu-tree-ghost',
                            chosenClass: 'menu-tree-dragging',
                            animation: 150,
                            emptyInsertThreshold: 12,
                            fallbackOnBody: true,
                            swapThreshold: 0.65,
                            onMove: (evt) => {
                                const dragged = evt.dragged;
                                const related = evt.related;
                                if (!related || !dragged) return true;

                                const relatedNode = related.closest('.menu-tree-node');
                                const relatedList = related.closest('.menu-tree-list');
                                if (!relatedList) return true;

                                // Never drop an item into its own subtree.
                                if (relatedNode && relatedNode.contains(dragged)) return false;

                                let dropDepth = 0;
                                if (relatedList.dataset.parentId !== '0') {
                                    const ownerNode = relatedList.closest('.menu-tree-node');
                                    dropDepth = ownerNode ? parseInt(ownerNode.dataset.depth || '0', 10) + 1 : 0;
                                }

                                if (dropDepth + subtreeHeight(dragged) > maxDepth) return false;

                                return true;
                            },
                            onEnd: (evt) => {
                                const dragged = evt.item;
                                const toList = evt.to;
                                if (!dragged || !toList) return;
                                if (evt.oldIndex === evt.newIndex && evt.from === evt.to) return;

                                const itemId = parseInt(dragged.dataset.itemId || '0', 10);
                                if (!itemId) return;

                                const newParentId = parseInt(toList.dataset.parentId || '0', 10) || 0;
                                const nodeSiblings = Array.from(toList.querySelectorAll(':scope > .menu-tree-node'));
                                let newPosition = nodeSiblings.indexOf(dragged);
                                if (newPosition < 0) newPosition = nodeSiblings.length;

                                const pageEl = root.closest('[wire\\:id]');
                                const component = window.Livewire && pageEl ? window.Livewire.find(pageEl.getAttribute('wire:id')) : null;
                                if (component) {
                                    component.call('moveItem', itemId, newParentId, newPosition);
                                }
                            },
                        });
                    });

                    if (!root.dataset.menuBuilderWired) {
                        root.dataset.menuBuilderWired = '1';

                        root.addEventListener('click', (event) => {
                            const toggle = event.target.closest('[data-menu-toggle]');
                            if (!toggle) return;
                            const node = toggle.closest('.menu-tree-node');
                            if (node) setExpanded(node, node.dataset.expanded !== '1');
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
                }

                document.addEventListener('DOMContentLoaded', initMenuBuilderSortables);
                document.addEventListener('livewire:navigated', initMenuBuilderSortables);
                if (window.Livewire && window.Livewire.hook) {
                    window.Livewire.hook('morph.updated', initMenuBuilderSortables);
                    window.Livewire.hook('component.initialized', initMenuBuilderSortables);
                }
                // Scripts pushed after Livewire boots (Filament SPA nav) still need init.
                initMenuBuilderSortables();
            })();
        </script>
    @endpush
</x-filament-panels::page>
