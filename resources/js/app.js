const SVG_NS = 'http://www.w3.org/2000/svg';

function createSvgElement(tag, attrs = {}) {
    const el = document.createElementNS(SVG_NS, tag);
    for (const [key, value] of Object.entries(attrs)) {
        el.setAttribute(key, String(value));
    }
    return el;
}

function readThemePalette() {
    const styles = getComputedStyle(document.documentElement);
    const get = (name, fallback) => (styles.getPropertyValue(name) || '').trim() || fallback;
    return {
        bg: get('--airel-bg', '#FFFFFF'),
        ink: get('--airel-ink', '#111111'),
        edge: get('--airel-edge', '#D4D4D8'),
        accent: get('--airel-accent', '#111111'),
        accentFg: get('--airel-accent-fg', '#FFFFFF'),
        orphanBg: get('--airel-orphan-bg', '#FFFBEB'),
        orphanBorder: get('--airel-orphan-border', '#B45309'),
        orphanInk: get('--airel-orphan-ink', '#92400E'),
    };
}

function createAirelKnowledgeGraph(initialGraph, initialActivePageId) {
    const VIEW_W = 1120;
    const VIEW_H = 680;

    return {
        nodes: [],
        edges: [],
        activePageId: initialActivePageId,
        hoveredId: null,
        orphansOnly: false,
        badgeMode: 'order',
        draggingNode: null,
        dragOriginX: 0,
        dragOriginY: 0,
        dragMoved: false,
        nodeElements: new Map(),
        edgeElements: new Map(),

        init() {
            this.syncGraph(initialGraph, initialActivePageId);
            window.addEventListener('appearance-updated', () => {
                this.$nextTick(() => this.renderSvg());
            });
        },

        truncateLabel(title, maxLen = 24) {
            const clean = String(title || '').trim();
            if (clean.length <= maxLen) {
                return clean;
            }
            return `${clean.slice(0, maxLen - 1).trimEnd()}…`;
        },

        hasOverlappingNodes() {
            for (let i = 0; i < this.nodes.length; i++) {
                for (let j = i + 1; j < this.nodes.length; j++) {
                    const dx = Math.abs(this.nodes[i].x - this.nodes[j].x);
                    const dy = Math.abs(this.nodes[i].y - this.nodes[j].y);
                    if (dx < 165 && dy < 66) {
                        return true;
                    }
                }
            }
            return false;
        },

        syncGraph(graph, activeId) {
            const safeGraph = graph || { nodes: [], edges: [] };
            this.nodes = (safeGraph.nodes || []).map((n, index) => ({
                ...n,
                order_index: index + 1,
                x: Number(n.x ?? n.graph_x ?? VIEW_W / 2),
                y: Number(n.y ?? n.graph_y ?? VIEW_H / 2),
            }));
            this.edges = (safeGraph.edges || []).map((e) => ({ ...e }));
            if (activeId !== undefined) {
                this.activePageId = activeId;
            }

            if (this.nodes.length > 1 && this.hasOverlappingNodes()) {
                this.resolveCollisions(40, true);
            }

            this.$nextTick(() => this.renderSvg());
        },

        toggleOrphansOnly() {
            this.orphansOnly = !this.orphansOnly;
            this.renderSvg();
        },

        setBadgeMode(mode) {
            if (mode === 'order' || mode === 'links') {
                this.badgeMode = mode;
                this.renderSvg();
            }
        },

        get orphanCount() {
            return this.nodes.filter((n) => n.is_orphan).length;
        },

        get visibleNodes() {
            if (!this.orphansOnly) {
                return this.nodes;
            }
            return this.nodes.filter((n) => n.is_orphan);
        },

        get visibleEdges() {
            if (this.orphansOnly) {
                return [];
            }
            return this.edges;
        },

        nodeById(id) {
            return this.nodes.find((n) => n.id === id);
        },

        nodeRadius(node) {
            return 16 + Math.min(Number(node.total_links || 0), 7) * 1.8;
        },

        isEdgeHighlighted(edge) {
            if (!this.hoveredId) {
                return false;
            }
            return edge.source === this.hoveredId || edge.target === this.hoveredId;
        },

        isNodeConnected(nodeId) {
            if (!this.hoveredId || nodeId === this.hoveredId) {
                return true;
            }
            return this.edges.some(
                (edge) =>
                    (edge.source === this.hoveredId && edge.target === nodeId) ||
                    (edge.target === this.hoveredId && edge.source === nodeId)
            );
        },

        edgeEndpoints(edge) {
            const source = this.nodeById(edge.source);
            const target = this.nodeById(edge.target);
            if (!source || !target) {
                return { x1: 0, y1: 0, x2: 0, y2: 0 };
            }

            const dx = target.x - source.x;
            const dy = target.y - source.y;
            const dist = Math.hypot(dx, dy) || 1;
            const sourceOffset = this.nodeRadius(source) + 3;
            const targetOffset = this.nodeRadius(target) + 7;

            if (dist <= sourceOffset + targetOffset) {
                return { x1: source.x, y1: source.y, x2: target.x, y2: target.y };
            }

            const ux = dx / dist;
            const uy = dy / dist;

            return {
                x1: source.x + ux * sourceOffset,
                y1: source.y + uy * sourceOffset,
                x2: target.x - ux * targetOffset,
                y2: target.y - uy * targetOffset,
            };
        },

        renderSvg() {
            const edgesLayer = this.$refs.edgesLayer;
            const nodesLayer = this.$refs.nodesLayer;
            if (!edgesLayer || !nodesLayer) {
                return;
            }

            edgesLayer.innerHTML = '';
            nodesLayer.innerHTML = '';
            this.edgeElements.clear();
            this.nodeElements.clear();

            const palette = readThemePalette();

            for (const edge of this.visibleEdges) {
                const pts = this.edgeEndpoints(edge);
                const line = createSvgElement('line', {
                    x1: pts.x1,
                    y1: pts.y1,
                    x2: pts.x2,
                    y2: pts.y2,
                    stroke: palette.edge,
                    'stroke-width': '1.35',
                    'stroke-opacity': '0.85',
                    'marker-end': 'url(#edge-arrow)',
                });
                edgesLayer.appendChild(line);
                this.edgeElements.set(edge.id, { edge, el: line });
            }

            for (const node of this.visibleNodes) {
                const radius = this.nodeRadius(node);
                const isActive = node.id === this.activePageId;
                const isOrphan = Boolean(node.is_orphan);

                const group = createSvgElement('g', {
                    transform: `translate(${node.x}, ${node.y})`,
                    style: 'cursor: pointer;',
                });

                const tooltip = createSvgElement('title');
                tooltip.textContent = `#${node.order_index} · ${node.title} (${node.total_links ?? 0} links)`;
                group.appendChild(tooltip);

                if (isActive) {
                    group.appendChild(
                        createSvgElement('circle', {
                            r: radius + 6,
                            fill: 'none',
                            stroke: palette.accent,
                            'stroke-width': '1.2',
                            'stroke-dasharray': '3 3',
                        })
                    );
                }

                group.appendChild(
                    createSvgElement('circle', {
                        r: radius,
                        fill: isOrphan ? palette.orphanBg : isActive ? palette.accent : palette.bg,
                        stroke: isOrphan ? palette.orphanBorder : isActive ? palette.accent : palette.ink,
                        'stroke-width': isActive ? '2' : '1.5',
                        'stroke-dasharray': isOrphan ? '4 2' : 'none',
                    })
                );

                const countText = createSvgElement('text', {
                    'text-anchor': 'middle',
                    dy: '0.35em',
                    fill: isOrphan ? palette.orphanInk : isActive ? palette.accentFg : palette.ink,
                    'font-family': 'JetBrains Mono, ui-monospace, monospace',
                    'font-size': '10.5',
                    'font-weight': '600',
                    style: 'pointer-events: none;',
                });
                countText.textContent = this.badgeMode === 'links'
                    ? String(node.total_links ?? 0)
                    : String(node.order_index ?? 1);
                group.appendChild(countText);

                const displayTitle = this.truncateLabel(node.title, 24);
                const pillWidth = Math.max(70, Math.min(196, displayTitle.length * 6.8 + 18));
                const pillY = radius + 7;

                group.appendChild(
                    createSvgElement('rect', {
                        x: -pillWidth / 2,
                        y: pillY,
                        width: pillWidth,
                        height: 22,
                        rx: 6,
                        fill: isOrphan ? palette.orphanBg : palette.bg,
                        'fill-opacity': '0.94',
                        stroke: isActive ? palette.accent : isOrphan ? palette.orphanBorder : palette.edge,
                        'stroke-width': isActive ? '1.1' : '0.9',
                        style: 'pointer-events: none;',
                    })
                );

                const labelText = createSvgElement('text', {
                    y: pillY + 14.5,
                    'text-anchor': 'middle',
                    fill: isOrphan ? palette.orphanInk : palette.ink,
                    'font-family': 'Inter, ui-sans-serif, system-ui, sans-serif',
                    'font-size': '11',
                    'font-weight': isActive ? '600' : '500',
                    style: 'pointer-events: none;',
                });
                labelText.textContent = displayTitle;
                group.appendChild(labelText);

                group.addEventListener('pointerdown', (event) => {
                    event.stopPropagation();
                    this.onNodePointerDown(event, node);
                });
                group.addEventListener('mouseenter', () => {
                    this.hoveredId = node.id;
                    nodesLayer.appendChild(group);
                    this.updateHighlights();
                });
                group.addEventListener('mouseleave', () => {
                    this.hoveredId = null;
                    this.updateHighlights();
                });

                nodesLayer.appendChild(group);
                this.nodeElements.set(node.id, { node, el: group });
            }

            this.updateHighlights();
        },

        updatePositions() {
            for (const { node, el } of this.nodeElements.values()) {
                el.setAttribute('transform', `translate(${node.x}, ${node.y})`);
            }

            for (const { edge, el } of this.edgeElements.values()) {
                const pts = this.edgeEndpoints(edge);
                el.setAttribute('x1', String(pts.x1));
                el.setAttribute('y1', String(pts.y1));
                el.setAttribute('x2', String(pts.x2));
                el.setAttribute('y2', String(pts.y2));
            }
        },

        updateHighlights() {
            const palette = readThemePalette();
            for (const { edge, el } of this.edgeElements.values()) {
                const highlighted = this.isEdgeHighlighted(edge);
                el.setAttribute('stroke', highlighted ? palette.accent : palette.edge);
                el.setAttribute('stroke-width', highlighted ? '1.9' : '1.35');
                el.setAttribute('stroke-opacity', this.hoveredId && !highlighted ? '0.2' : '0.85');
                el.setAttribute('marker-end', highlighted ? 'url(#edge-arrow-active)' : 'url(#edge-arrow)');
            }

            for (const { node, el } of this.nodeElements.values()) {
                const connected = this.isNodeConnected(node.id);
                el.setAttribute('opacity', this.hoveredId && !connected ? '0.25' : '1');
            }
        },

        svgPoint(event) {
            const svg = this.$refs.svg;
            if (!svg) {
                return { x: 0, y: 0 };
            }
            const rect = svg.getBoundingClientRect();
            const scaleX = VIEW_W / Math.max(rect.width, 1);
            const scaleY = VIEW_H / Math.max(rect.height, 1);
            return {
                x: (event.clientX - rect.left) * scaleX,
                y: (event.clientY - rect.top) * scaleY,
            };
        },

        onNodePointerDown(event, node) {
            const pt = this.svgPoint(event);
            this.draggingNode = node;
            this.dragOriginX = pt.x;
            this.dragOriginY = pt.y;
            this.dragMoved = false;
        },

        onPointerMove(event) {
            if (!this.draggingNode) {
                return;
            }
            const pt = this.svgPoint(event);
            const dx = pt.x - this.dragOriginX;
            const dy = pt.y - this.dragOriginY;

            if (Math.hypot(dx, dy) > 4) {
                this.dragMoved = true;
            }

            this.draggingNode.x = Math.max(105, Math.min(VIEW_W - 105, Math.round(pt.x)));
            this.draggingNode.y = Math.max(55, Math.min(VIEW_H - 75, Math.round(pt.y)));
            this.updatePositions();
        },

        onPointerUp() {
            if (!this.draggingNode) {
                return;
            }

            const node = this.draggingNode;
            const moved = this.dragMoved;
            this.draggingNode = null;
            this.dragMoved = false;

            if (!moved) {
                this.$wire.selectPage(node.id);
                return;
            }

            this.$wire.updatePagePosition(node.id, Math.round(node.x), Math.round(node.y));
        },

        resolveCollisions(iterations = 35, reseedIfClustered = false) {
            const minDx = 215;
            const minDy = 92;

            if (reseedIfClustered && this.nodes.length > 1) {
                const cx = VIEW_W / 2;
                const cy = (VIEW_H - 40) / 2;
                const rx = Math.min(390, 175 + this.nodes.length * 28);
                const ry = Math.min(220, 120 + this.nodes.length * 16);
                this.nodes.forEach((node, idx) => {
                    const angle = (idx / this.nodes.length) * Math.PI * 2 - Math.PI / 2;
                    node.x = cx + Math.cos(angle) * rx;
                    node.y = cy + Math.sin(angle) * ry;
                });
            }

            for (let pass = 0; pass < iterations; pass++) {
                for (let i = 0; i < this.nodes.length; i++) {
                    for (let j = i + 1; j < this.nodes.length; j++) {
                        const a = this.nodes[i];
                        const b = this.nodes[j];
                        let dx = b.x - a.x;
                        let dy = b.y - a.y;

                        if (Math.abs(dx) < 1 && Math.abs(dy) < 1) {
                            dx = (i % 2 === 0 ? 1 : -1) * 12;
                            dy = 8;
                        }

                        const overlapX = minDx - Math.abs(dx);
                        const overlapY = minDy - Math.abs(dy);

                        if (overlapX > 0 && overlapY > 0) {
                            if (overlapX < overlapY * 1.6) {
                                const push = (overlapX / 2) * (dx >= 0 ? 1 : -1);
                                a.x -= push;
                                b.x += push;
                            } else {
                                const push = (overlapY / 2) * (dy >= 0 ? 1 : -1);
                                a.y -= push;
                                b.y += push;
                            }
                        }
                    }
                }

                for (const node of this.nodes) {
                    node.x = Math.max(110, Math.min(VIEW_W - 110, node.x));
                    node.y = Math.max(55, Math.min(VIEW_H - 85, node.y));
                }
            }

            for (const node of this.nodes) {
                node.x = Math.round(node.x);
                node.y = Math.round(node.y);
            }
        },

        persistAllPositions() {
            const payload = this.nodes.map((node) => ({
                id: node.id,
                x: Math.round(node.x),
                y: Math.round(node.y),
            }));
            this.$wire.updateGraphPositions(payload);
        },

        runForceLayout() {
            if (this.nodes.length === 0) {
                return;
            }

            const cx = VIEW_W / 2;
            const cy = (VIEW_H - 40) / 2;

            // Start from a clean wide ellipse so force layout untangles evenly.
            const rx = Math.min(390, 180 + this.nodes.length * 26);
            const ry = Math.min(215, 120 + this.nodes.length * 14);
            this.nodes.forEach((node, idx) => {
                const angle = (idx / Math.max(this.nodes.length, 1)) * Math.PI * 2 - Math.PI / 2;
                node.x = cx + Math.cos(angle) * rx;
                node.y = cy + Math.sin(angle) * ry;
            });

            for (let step = 0; step < 85; step++) {
                const forces = new Map(this.nodes.map((n) => [n.id, { fx: 0, fy: 0 }]));

                for (let i = 0; i < this.nodes.length; i++) {
                    for (let j = i + 1; j < this.nodes.length; j++) {
                        const a = this.nodes[i];
                        const b = this.nodes[j];
                        const dx = b.x - a.x || 1;
                        const dy = b.y - a.y || 1;
                        const dist = Math.max(Math.hypot(dx, dy), 48);
                        const repulse = 52000 / (dist * dist);
                        const rfx = (dx / dist) * repulse;
                        const rfy = (dy / dist) * repulse;

                        forces.get(a.id).fx -= rfx;
                        forces.get(a.id).fy -= rfy;
                        forces.get(b.id).fx += rfx;
                        forces.get(b.id).fy += rfy;
                    }
                }

                for (const edge of this.edges) {
                    const source = this.nodeById(edge.source);
                    const target = this.nodeById(edge.target);
                    if (!source || !target) {
                        continue;
                    }
                    const dx = target.x - source.x;
                    const dy = target.y - source.y;
                    const dist = Math.max(Math.hypot(dx, dy), 1);
                    const ideal = 250;
                    const attract = (dist - ideal) * 0.024;
                    const ax = (dx / dist) * attract;
                    const ay = (dy / dist) * attract;

                    forces.get(source.id).fx += ax;
                    forces.get(source.id).fy += ay;
                    forces.get(target.id).fx -= ax;
                    forces.get(target.id).fy -= ay;
                }

                for (const node of this.nodes) {
                    const f = forces.get(node.id);
                    const targetX = node.is_orphan ? 170 : cx;
                    const targetY = node.is_orphan ? 120 : cy;
                    f.fx += (targetX - node.x) * 0.008;
                    f.fy += (targetY - node.y) * 0.008;

                    node.x = Math.max(110, Math.min(VIEW_W - 110, node.x + Math.max(-22, Math.min(22, f.fx))));
                    node.y = Math.max(55, Math.min(VIEW_H - 85, node.y + Math.max(-22, Math.min(22, f.fy))));
                }
            }

            this.resolveCollisions(40, false);
            this.updatePositions();
            this.persistAllPositions();
        },

        arrangeByOrder() {
            if (this.nodes.length === 0) {
                return;
            }

            const count = this.nodes.length;
            const cols = count <= 2 ? count : count <= 6 ? 3 : 4;
            const rows = Math.ceil(count / cols);
            const padX = 150;
            const padY = 95;
            const usableW = VIEW_W - padX * 2;
            const usableH = VIEW_H - padY - 120;
            const stepX = cols > 1 ? usableW / (cols - 1) : 0;
            const stepY = rows > 1 ? Math.min(185, usableH / (rows - 1)) : 0;
            const startY = rows === 1 ? (VIEW_H - 40) / 2 : padY + Math.max(0, (usableH - stepY * (rows - 1)) / 2);

            this.nodes.forEach((node, idx) => {
                const col = idx % cols;
                const row = Math.floor(idx / cols);
                node.x = Math.round(cols === 1 ? VIEW_W / 2 : padX + col * stepX);
                node.y = Math.round(startY + row * stepY);
            });

            this.updatePositions();
            this.persistAllPositions();
        },
    };
}

function createAirelMarkdownEditor(initialPages) {
    return {
        pages: initialPages || [],
        acOpen: false,
        acQuery: '',
        acStart: -1,
        acIndex: 0,

        syncPages(pages) {
            this.pages = pages || [];
        },

        get acMatches() {
            const q = this.acQuery.trim().toLowerCase();
            return this.pages
                .filter((p) => q === '' || p.title.toLowerCase().includes(q) || (p.category || '').toLowerCase().includes(q))
                .slice(0, 6);
        },

        checkAutocomplete() {
            const el = this.$refs.editor;
            if (!el) {
                return;
            }
            const pos = el.selectionStart ?? 0;
            const before = el.value.slice(0, pos);
            const match = before.match(/\[\[([^\[\]\r\n]*)$/);

            if (!match) {
                this.acOpen = false;
                this.acStart = -1;
                return;
            }

            this.acStart = pos - match[0].length;
            this.acQuery = match[1];
            this.acOpen = true;
            this.acIndex = 0;
        },

        onEditorKeydown(event) {
            if (!this.acOpen) {
                return;
            }

            const matches = this.acMatches;

            if (event.key === 'Escape') {
                event.preventDefault();
                this.acOpen = false;
                return;
            }

            if (matches.length === 0) {
                return;
            }

            if (event.key === 'ArrowDown') {
                event.preventDefault();
                this.acIndex = (this.acIndex + 1) % matches.length;
                return;
            }

            if (event.key === 'ArrowUp') {
                event.preventDefault();
                this.acIndex = (this.acIndex - 1 + matches.length) % matches.length;
                return;
            }

            if (event.key === 'Enter' || event.key === 'Tab') {
                event.preventDefault();
                this.pickAutocomplete(matches[this.acIndex].title);
            }
        },

        pickAutocomplete(title) {
            const el = this.$refs.editor;
            if (!el || this.acStart < 0) {
                return;
            }

            const end = el.selectionStart ?? el.value.length;
            const insertion = `[[${title}]]`;
            const nextValue = el.value.slice(0, this.acStart) + insertion + el.value.slice(end);
            const nextCaret = this.acStart + insertion.length;

            this.applyEditorValue(el, nextValue, nextCaret);
            this.acOpen = false;
            this.acStart = -1;
        },

        wrapSelection(prefix, suffix, placeholder) {
            const el = this.$refs.editor;
            if (!el) {
                return;
            }

            const start = el.selectionStart ?? el.value.length;
            const end = el.selectionEnd ?? start;
            const selected = el.value.slice(start, end) || placeholder;
            const nextValue = el.value.slice(0, start) + prefix + selected + suffix + el.value.slice(end);
            const caretPos = start + prefix.length + selected.length + suffix.length;

            this.applyEditorValue(el, nextValue, caretPos);
        },

        insertLinePrefix(prefix) {
            const el = this.$refs.editor;
            if (!el) {
                return;
            }

            const start = el.selectionStart ?? el.value.length;
            const lineStart = el.value.lastIndexOf('\n', start - 1) + 1;
            const nextValue = el.value.slice(0, lineStart) + prefix + el.value.slice(lineStart);
            const caretPos = start + prefix.length;

            this.applyEditorValue(el, nextValue, caretPos);
        },

        triggerWikiLink() {
            const el = this.$refs.editor;
            if (!el) {
                return;
            }

            const start = el.selectionStart ?? el.value.length;
            const end = el.selectionEnd ?? start;
            const nextValue = el.value.slice(0, start) + '[[' + el.value.slice(end);
            const caretPos = start + 2;

            this.applyEditorValue(el, nextValue, caretPos);
            this.checkAutocomplete();
        },

        applyEditorValue(el, value, caretPos) {
            el.value = value;
            el.focus();
            el.setSelectionRange(caretPos, caretPos);
            el.dispatchEvent(new Event('input', { bubbles: true }));
        },
    };
}

function createAirelCommandPalette(initialPages, exportZipUrl) {
    return {
        open: false,
        query: '',
        selectedIndex: 0,
        pages: initialPages || [],
        exportZipUrl: exportZipUrl || '',

        syncPages(pages) {
            this.pages = pages || [];
        },

        openPalette() {
            this.open = true;
            this.query = '';
            this.selectedIndex = 0;
            this.$nextTick(() => this.$refs.paletteInput?.focus());
        },

        closePalette() {
            this.open = false;
        },

        get items() {
            const q = this.query.trim().toLowerCase();

            const pageItems = this.pages.map((p) => ({
                id: `page-${p.id}`,
                group: 'Pages',
                icon: p.icon || '📄',
                label: p.title,
                meta: p.category || 'Note',
                run: () => this.$wire.selectPage(p.id),
            }));

            const viewItems = [
                { id: 'view-document', group: 'Views', icon: '📝', label: 'Document Editor', meta: 'Mode A', run: () => this.$wire.setViewMode('document') },
                { id: 'view-graph', group: 'Views', icon: '🕸️', label: 'Knowledge Graph', meta: 'Mode B', run: () => this.$wire.setViewMode('graph') },
                { id: 'view-database', group: 'Views', icon: '▦', label: 'Database & Kanban', meta: 'Mode C', run: () => this.$wire.setViewMode('database') },
            ];

            const actionItems = [
                { id: 'act-share', group: 'Actions', icon: '↗', label: 'Share Active Note (Public / Collaborative)', meta: 'Share', run: () => this.$wire.openShareModal() },
                { id: 'act-settings', group: 'Settings', icon: '⚙', label: 'Open Workspace & Account Settings', meta: 'Settings', run: () => this.$wire.openSettingsModal('workspace') },
                { id: 'act-settings-sharing', group: 'Settings', icon: '↗', label: 'Manage Shared Links', meta: 'Settings', run: () => this.$wire.openSettingsModal('sharing') },
                { id: 'act-settings-tags', group: 'Settings', icon: '#', label: 'Manage Workspace Tags', meta: 'Settings', run: () => this.$wire.openSettingsModal('tags') },
                { id: 'act-appearance', group: 'Appearance', icon: '◐', label: 'Appearance & Theme Settings', meta: 'Theme', run: () => this.$wire.openSettingsModal('appearance') },
                { id: 'act-cycle-theme', group: 'Appearance', icon: '☀', label: 'Switch Theme (Light / Dark / Sepia)', meta: 'Theme', run: () => this.$wire.cycleTheme() },
                { id: 'act-lang-id', group: 'Language', icon: 'ID', label: 'Ganti Bahasa ke Bahasa Indonesia', meta: 'Bahasa', run: () => this.$wire.updateLocale('id') },
                { id: 'act-lang-en', group: 'Language', icon: 'EN', label: 'Switch Language to English', meta: 'Language', run: () => this.$wire.updateLocale('en') },
                { id: 'act-daily', group: 'Actions', icon: '📅', label: "Open Today's Daily Note", meta: 'Daily', run: () => this.$wire.openOrCreateDailyNote() },
                { id: 'act-new', group: 'Actions', icon: '+', label: 'Create Blank Note', meta: 'New', run: () => this.$wire.createPage() },
                { id: 'act-tpl-meeting', group: 'Templates', icon: '🗓️', label: 'New Meeting Notes', meta: 'Template', run: () => this.$wire.createPageFromTemplate('meeting') },
                { id: 'act-tpl-rfc', group: 'Templates', icon: '🏗️', label: 'New Architecture RFC', meta: 'Template', run: () => this.$wire.createPageFromTemplate('rfc') },
                { id: 'act-tpl-study', group: 'Templates', icon: '📘', label: 'New Study Summary', meta: 'Template', run: () => this.$wire.createPageFromTemplate('study') },
                { id: 'act-tpl-weekly', group: 'Templates', icon: '🧭', label: 'New Weekly Hub', meta: 'Template', run: () => this.$wire.createPageFromTemplate('weekly') },
                { id: 'act-ai-synth', group: 'Groq AI', icon: '◎', label: 'Synthesize & Extract Key Concepts', meta: 'AI', run: () => this.$wire.synthesizeActivePage() },
                { id: 'act-ai-links', group: 'Groq AI', icon: '⇄', label: 'Auto-Suggest Missing [[Wiki-Links]]', meta: 'AI', run: () => this.$wire.suggestMissingLinks() },
                { id: 'act-ai-struct', group: 'Groq AI', icon: '≡', label: 'Structure Rough Notes', meta: 'AI', run: () => this.$wire.structureActiveNote() },
                { id: 'act-ai-cards', group: 'Groq AI', icon: '▣', label: 'Generate Study Flashcards', meta: 'AI', run: () => this.$wire.generateStudyFlashcards() },
                { id: 'act-ai-orphans', group: 'Groq AI', icon: '◌', label: 'Batch Orphan Rescue (Graph)', meta: 'AI', run: () => this.$wire.runBatchOrphanRescue() },
                { id: 'act-toggle-left', group: 'Layout', icon: '«', label: 'Toggle Left Sidebar (Ctrl+\\)', meta: 'View', run: () => window.dispatchEvent(new CustomEvent('toggle-left-sidebar')) },
                { id: 'act-toggle-right', group: 'Layout', icon: '»', label: 'Toggle Vault AI Sidebar (Ctrl+Shift+\\)', meta: 'View', run: () => window.dispatchEvent(new CustomEvent('toggle-right-sidebar')) },
                { id: 'act-focus-mode', group: 'Layout', icon: '□', label: 'Toggle Focus Mode (Hide Both Sidebars)', meta: 'Focus', run: () => window.dispatchEvent(new CustomEvent('toggle-focus-mode')) },
                { id: 'act-export-zip', group: 'Export', icon: '↓', label: 'Export Entire Workspace (.zip)', meta: 'Markdown', run: () => { if (this.exportZipUrl) window.location.href = this.exportZipUrl; } },
            ];

            const all = [...pageItems, ...viewItems, ...actionItems];

            if (q === '') {
                return all.slice(0, 14);
            }

            return all
                .filter((item) => item.label.toLowerCase().includes(q) || item.group.toLowerCase().includes(q) || item.meta.toLowerCase().includes(q))
                .slice(0, 14);
        },

        onPaletteKeydown(event) {
            const list = this.items;

            if (event.key === 'Escape') {
                event.preventDefault();
                this.closePalette();
                return;
            }

            if (list.length === 0) {
                return;
            }

            if (event.key === 'ArrowDown') {
                event.preventDefault();
                this.selectedIndex = (this.selectedIndex + 1) % list.length;
                return;
            }

            if (event.key === 'ArrowUp') {
                event.preventDefault();
                this.selectedIndex = (this.selectedIndex - 1 + list.length) % list.length;
                return;
            }

            if (event.key === 'Enter') {
                event.preventDefault();
                this.executeItem(list[this.selectedIndex]);
            }
        },

        executeItem(item) {
            if (!item) {
                return;
            }
            this.closePalette();
            item.run();
        },
    };
}

function createAirelIdleGuard(initialMinutes) {
    return {
        timeoutMinutes: Number(initialMinutes || 0),
        warningVisible: false,
        countdown: 60,
        lastActivityAt: Date.now(),
        intervalId: null,

        init() {
            const markActive = () => {
                if (!this.warningVisible) {
                    this.lastActivityAt = Date.now();
                }
            };

            ['mousemove', 'keydown', 'pointerdown', 'scroll', 'touchstart'].forEach((evt) => {
                window.addEventListener(evt, markActive, { passive: true });
            });

            this.startWatcher();
        },

        updateTimeout(minutes) {
            this.timeoutMinutes = Number(minutes || 0);
            this.warningVisible = false;
            this.countdown = 60;
            this.lastActivityAt = Date.now();
        },

        staySignedIn() {
            this.warningVisible = false;
            this.countdown = 60;
            this.lastActivityAt = Date.now();
        },

        startWatcher() {
            if (this.intervalId) {
                clearInterval(this.intervalId);
            }

            this.intervalId = setInterval(() => {
                if (this.timeoutMinutes <= 0) {
                    this.warningVisible = false;
                    return;
                }

                const totalMs = this.timeoutMinutes * 60 * 1000;
                const elapsedMs = Date.now() - this.lastActivityAt;
                const remainingSec = Math.ceil((totalMs - elapsedMs) / 1000);

                if (remainingSec <= 0) {
                    clearInterval(this.intervalId);
                    this.$refs.autoLogoutForm?.submit();
                    return;
                }

                if (remainingSec <= 60) {
                    this.warningVisible = true;
                    this.countdown = remainingSec;
                }
            }, 1000);
        },
    };
}

function applyAppearanceToDocument(detail) {
    const root = document.documentElement;
    if (detail.theme) {
        root.dataset.theme = detail.theme;
        try { localStorage.setItem('airel.theme', detail.theme); } catch (e) {}
        const metaTheme = document.querySelector('meta[name="theme-color"]');
        if (metaTheme) {
            metaTheme.setAttribute('content', detail.theme === 'dark' ? '#0C0C0E' : detail.theme === 'sepia' ? '#FAF6EE' : '#FFFFFF');
        }
    }
    if (detail.accent) {
        root.dataset.accent = detail.accent;
        try { localStorage.setItem('airel.accent', detail.accent); } catch (e) {}
    }
    if (detail.editorFont) {
        root.dataset.editorFont = detail.editorFont;
    }
    if (detail.pageWidth) {
        root.dataset.pageWidth = detail.pageWidth;
    }
}

window.addEventListener('appearance-updated', (event) => {
    applyAppearanceToDocument(event.detail || {});
});

// PWA Install Prompt + Service Worker Registration
window.__airelDeferredInstallPrompt = null;

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    window.__airelDeferredInstallPrompt = event;
    window.dispatchEvent(new CustomEvent('pwa-installable'));
});

window.addEventListener('appinstalled', () => {
    window.__airelDeferredInstallPrompt = null;
    window.dispatchEvent(new CustomEvent('pwa-installed'));
});

window.installAirelPwa = async () => {
    const promptEvent = window.__airelDeferredInstallPrompt;
    if (!promptEvent) {
        return;
    }
    promptEvent.prompt();
    await promptEvent.userChoice;
    window.__airelDeferredInstallPrompt = null;
};

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}

window.airelKnowledgeGraph = createAirelKnowledgeGraph;
window.airelMarkdownEditor = createAirelMarkdownEditor;
window.airelCommandPalette = createAirelCommandPalette;
window.airelIdleGuard = createAirelIdleGuard;

function registerAlpineComponents() {
    if (!window.Alpine) {
        return;
    }
    window.Alpine.data('airelKnowledgeGraph', createAirelKnowledgeGraph);
    window.Alpine.data('airelMarkdownEditor', createAirelMarkdownEditor);
    window.Alpine.data('airelCommandPalette', createAirelCommandPalette);
    window.Alpine.data('airelIdleGuard', createAirelIdleGuard);
}

registerAlpineComponents();
document.addEventListener('alpine:init', registerAlpineComponents);
