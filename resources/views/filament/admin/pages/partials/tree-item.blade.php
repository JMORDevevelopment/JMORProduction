{{--
    One tree node for the Menu Builder (recursive partial).
    Expects: $item (Menu model), $children (Collection of [item, children] pairs),
             $depth (int, 0 = top level), $canCreate/$canUpdate/$canDelete (bools),
             $maxDepth (int).
    The node itself is the SortableJS draggable ([data-item-id]); its direct
    children list is a drop zone (.menu-tree-list[data-parent-id]) so drops can
    both reorder siblings and reparent. A childless or collapsed node also
    shows an indented "drop here to nest" strip, so making it a parent is an
    explicit target instead of the row's bottom edge.
--}}
<div class="menu-tree-node{{ $children->isNotEmpty() ? ' has-children is-expanded' : '' }}"
     wire:key="menu-node-{{ $item->id }}"
     data-item-id="{{ $item->id }}"
     data-parent-id="{{ $item->parent_id }}"
     data-depth="{{ $depth }}"
     data-expanded="{{ $children->isNotEmpty() ? '1' : '0' }}"
     style="margin-left: {{ 40 * $depth }}px;">

    <div class="menu-tree-row">
        @if ($depth > 0)<span class="menu-tree-connector" aria-hidden="true"></span>@endif

        @if($children->isNotEmpty())
            <button type="button" class="menu-tree-toggle" data-menu-toggle="{{ $item->id }}"
                    aria-label="Collapse {{ $item->title }}" aria-expanded="true">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        @else
            <span class="menu-tree-toggle-spacer" aria-hidden="true"></span>
        @endif

        @if ($canUpdate)
            <span class="menu-tree-handle" data-menu-handle="{{ $item->id }}" tabindex="0"
                  role="button"
                  aria-label="Drag {{ $item->title }} to reorder or move it into another item. Arrow up and down reorder, arrow right indents, arrow left outdents."
                  title="Drag to reorder or move. Arrow keys: up/down reorder, right indents, left outdents">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg>
            </span>
        @else
            <span class="menu-tree-handle menu-tree-handle-disabled" aria-hidden="true">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg>
            </span>
        @endif

        <span class="menu-tree-title" title="{{ $item->title }}">{{ $item->title }}</span>

        @if ($item->url)
            <span class="menu-tree-url" title="{{ $item->url }}">{{ $item->url }}</span>
        @else
            <span class="menu-tree-url menu-tree-url-empty" title="No URL — grouping item">—</span>
        @endif

        {{-- The Menu model has no status flag, so no badge is rendered (per spec: show only if one exists). --}}

        <span class="menu-tree-actions">
            @if ($canCreate && $depth < $maxDepth)
                <button type="button" class="menu-tree-icon-btn menu-tree-add-child"
                        wire:click="mountAction('addChild', {'recordId': {{ $item->id }}})"

                        title="Add child to {{ $item->title }}" aria-label="Add child to {{ $item->title }}">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg>
                </button>
            @endif

            @if ($canUpdate)
                <button type="button" class="menu-tree-icon-btn menu-tree-edit"
                        wire:click="mountAction('editItem', {'recordId': {{ $item->id }}})"

                        title="Edit {{ $item->title }}" aria-label="Edit {{ $item->title }}">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16.862 3.487a2.25 2.25 0 1 1 3.182 3.182L7.5 19.213l-4.5 1.287 1.287-4.5L16.863 3.487Z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
            @endif

            @if ($canDelete)
                <button type="button" class="menu-tree-icon-btn menu-tree-delete"
                        wire:click="mountAction('deleteItem', {'recordId': {{ $item->id }}})"

                        title="Delete {{ $item->title }}" aria-label="Delete {{ $item->title }}">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
            @endif
        </span>
    </div>

    <div class="menu-tree-list menu-tree-children"
         data-parent-id="{{ $item->id }}"
         @if($children->isNotEmpty())data-menu-children="{{ $item->id }}"@endif>
        @foreach ($children as $child)
            @include('filament.admin.pages.partials.tree-item', [
                'item' => $child['item'],
                'children' => $child['children'],
                'depth' => $depth + 1,
            ])
        @endforeach
        @if($children->isEmpty())
            <div class="menu-tree-drop-spacer" aria-hidden="true"></div>
        @endif
    </div>

    {{-- Explicit "make a child" target: visible when this node has no
         children or is collapsed, hidden while its children list is open. --}}
    @if ($depth < $maxDepth)
        <div class="menu-tree-list menu-tree-drop-zone"
             data-parent-id="{{ $item->id }}"
             data-drop-zone="{{ $item->id }}">
            <span class="menu-tree-drop-hint" aria-hidden="true">Drop here to nest under {{ $item->title }}</span>
        </div>
    @endif
</div>
