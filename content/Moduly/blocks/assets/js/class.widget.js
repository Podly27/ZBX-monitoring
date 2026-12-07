class CWidgetBlocks extends CWidget {
    onStart() {
        this._updateHeaderMode();
        this._blocks_path = undefined;
        this._blocks_direct = 0;
        this._body.addEventListener('pointermove', event => {
            const tile = event.target.closest('.blocks-item');
            if (tile && this.isEditMode() && !this._blocks_dragging) {
                tile.style.cursor = this._edgeCursor(this._tileEdges(tile, event));
            }
        });
        this._body.addEventListener('pointerdown', event => this._editTile(event));
        this._body.addEventListener('click', event => {
            const button = event.target.closest('button[data-blocks-path]');
            if (!button || !this._body.contains(button) || this.isEditMode()) { return; }
            this._blocks_path = button.dataset.blocksPath;
            this._blocks_direct = Number(button.dataset.blocksDirect);
            this._startUpdating();
        });
    }
    onEdit() { this._updateHeaderMode(); }
    setContents(response) {
        super.setContents(response);
        this._applyLayout();
    }
    _layout() {
        try { const value = JSON.parse(this._fields.tile_layout || '{}');
            if (!value || typeof value !== 'object' || Array.isArray(value)) { return {}; }
            if (value._version !== 2) {
                for (const key of Object.keys(value)) {
                    const old = value[key];
                    if (Array.isArray(old) && old.length === 4 && old.every(Number.isInteger)) {
                        value[key] = [old[0] * 10, old[1] * 10, old[2] * 10 - 1, old[3] * 10 - 3];
                    }
                }
            }
            value._version = 2;
            return value;
        } catch { return {}; }
    }
    _applyLayout() {
        const grid = this._body.querySelector('.blocks-grid');
        if (!grid) { return; }
        const layout = this._layout();
        grid.classList.add('blocks-custom-grid');
        [...grid.children].forEach((tile, index) => {
            const saved = layout[tile.dataset.layoutKey];
            const valid = Array.isArray(saved) && saved.length === 4 && saved.every(Number.isInteger);
            const single = grid.classList.contains('blocks-single') && grid.children.length === 1;
            const [x, y, w, h] = valid ? saved : (single
                ? [0, 0, 120, Math.max(30, Math.floor((grid.parentElement.clientHeight - 24) / 4))]
                : [(index % 3) * 40, Math.floor(index / 3) * 50, 39, 47]);
            const width = Math.max(10, Math.min(120, w));
            tile.style.gridColumn = `${Math.max(1, Math.min(121 - width, x + 1))} / span ${width}`;
            tile.style.gridRow = `${Math.max(1, Math.min(10000, y + 1))} / span ${Math.max(20, Math.min(500, h))}`;
        });
    }
    _tileEdges(tile, event) {
        const rect = tile.getBoundingClientRect();
        const margin = Math.min(10, rect.width / 4, rect.height / 4);
        return {left: event.clientX <= rect.left + margin, right: event.clientX >= rect.right - margin,
            top: event.clientY <= rect.top + margin, bottom: event.clientY >= rect.bottom - margin};
    }
    _edgeCursor(edges) {
        if ((edges.top && edges.left) || (edges.bottom && edges.right)) { return 'nwse-resize'; }
        if ((edges.top && edges.right) || (edges.bottom && edges.left)) { return 'nesw-resize'; }
        if (edges.left || edges.right) { return 'ew-resize'; }
        if (edges.top || edges.bottom) { return 'ns-resize'; }
        return 'move';
    }
    _editTile(event) {
        const tile = event.target.closest('.blocks-item');
        if (!tile || !this.isEditMode() || event.button !== 0 || this._blocks_dragging) { return; }
        event.preventDefault();
        event.stopPropagation();
        const edges = this._tileEdges(tile, event);
        const grid = tile.parentElement;
        const x = parseInt(tile.style.gridColumn) - 1;
        const y = parseInt(tile.style.gridRow) - 1;
        const w = Number(tile.style.gridColumn.split('span ')[1]);
        const h = Number(tile.style.gridRow.split('span ')[1]);
        const startX = event.clientX, startY = event.clientY;
        const step = grid.clientWidth / 120;
        const resize = Object.values(edges).some(Boolean);
        const layout = this._layout();
        let next = [x, y, w, h];
        this._blocks_dragging = true;
        tile.style.cursor = this._edgeCursor(edges);
        tile.setPointerCapture(event.pointerId);
        this._stopUpdating();
        const move = e => {
            if (e.pointerId !== event.pointerId) { return; }
            const dx = Math.round((e.clientX - startX) / step);
            const dy = Math.round((e.clientY - startY) / 4);
            if (resize) {
                let left = x, top = y, right = x + w, bottom = y + h;
                if (edges.left) { left = Math.max(0, Math.min(right - 10, x + dx)); }
                if (edges.right) { right = Math.max(x + 10, Math.min(120, x + w + dx)); }
                if (edges.top) { top = Math.max(0, Math.min(bottom - 20, y + dy)); }
                if (edges.bottom) { bottom = Math.max(y + 20, Math.min(y + 500, y + h + dy)); }
                top = Math.max(top, bottom - 500);
                next = [left, top, right - left, bottom - top];
            }
            else {
                next = [Math.max(0, Math.min(120 - w, x + dx)), Math.max(0, Math.min(9999, y + dy)), w, h];
            }
            tile.style.gridColumn = `${next[0] + 1} / span ${next[2]}`;
            tile.style.gridRow = `${next[1] + 1} / span ${next[3]}`;
        };
        const finish = e => {
            if (e && e.pointerId !== event.pointerId) { return; }
            tile.removeEventListener('pointermove', move);
            tile.removeEventListener('pointerup', finish);
            tile.removeEventListener('pointercancel', cancel);
            tile.removeEventListener('lostpointercapture', cancel);
            if (tile.hasPointerCapture(event.pointerId)) { tile.releasePointerCapture(event.pointerId); }
            this._blocks_dragging = false;
            layout[tile.dataset.layoutKey] = next;
            layout._version = 2;
            this._fields.tile_layout = JSON.stringify(layout);
            this._startUpdating();
        };
        const cancel = e => {
            if (e.pointerId !== event.pointerId) { return; }
            next = [x, y, w, h]; finish(e); this._applyLayout();
        };
        tile.addEventListener('pointermove', move);
        tile.addEventListener('pointerup', finish);
        tile.addEventListener('pointercancel', cancel);
        tile.addEventListener('lostpointercapture', cancel);
    }
    _updateHeaderMode() {
        this._target.classList.add('severity-blocks-widget');
        this._target.classList.toggle('severity-blocks-view-mode', !this.isEditMode());
    }
    getUpdateRequestData() {
        return {...super.getUpdateRequestData(), blocks_path: this._blocks_path,
            blocks_direct: this._blocks_direct};
    }
}
