const SVG_NS = 'http://www.w3.org/2000/svg';

function createSvgElement(tag, attrs = {}) {
    const el = document.createElementNS(SVG_NS, tag);
    for (const [key, value] of Object.entries(attrs)) {
        el.setAttribute(key, String(value));
    }
    return el;
}

function createAirelKnowledgeGraph(initialGraph, initialActivePageId) {
    return {
        nodes: [],
        edges: [],
        activePageId: initialActivePageId,
        hoveredId: null,
        orphansOnly: false,
        draggingNode: null,
        dragOriginX: 0,
        dragOriginY: 0,
        dragMoved: false,
        nodeElements: new Map(),
        edgeElements: new Map(),

        init() {
            this.syncGraph(initialGraph, initialActivePageId);
        },

        syncGraph(graph, activeId) {
            const safeGraph = graph || { nodes: [], edges: [] };
            this.nodes = (safeGraph.nodes || []).map((n) => ({
                ...n,
                x: Number(n.x ?? n.graph_x ?? 450),
                y: Number(n.y ?? n.graph_y ?? 280),
            }));
            this.edges = (safeGraph.edges || []).map((e) => ({ ...e }));
            if (activeId !== undefined) {
                this.activePageId = activeId;
            }
            this.$nextTick(() => this.renderSvg());
        },

        toggleOrphansOnly() {
            this.orphansOnly = !this.orphansOnly;
            this.renderSvg();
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
            return 15 + Math.min(Number(node.total_links || 0), 8) * 2;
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
            const sourceOffset = this.nodeRadius(source) + 2;
            const targetOffset = this.nodeRadius(target) + 6;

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

            for (const edge of this.visibleEdges) {
                const pts = this.edgeEndpoints(edge);
                const line = createSvgElement('line', {
                    x1: pts.x1,
                    y1: pts.y1,
                    x2: pts.x2,
                    y2: pts.y2,
                    stroke: '#D4D4D8',
                    'stroke-width': '1.25',
                    'stroke-opacity': '0.9',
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

                if (isActive) {
                    group.appendChild(
                        createSvgElement('circle', {
                            r: radius + 6,
                            fill: 'none',
                            stroke: '#111111',
                            'stroke-width': '1',
                            'stroke-dasharray': '3 3',
                        })
                    );
                }

                group.appendChild(
                    createSvgElement('circle', {
                        r: radius,
                        fill: isOrphan ? '#FFFBEB' : isActive ? '#111111' : '#FFFFFF',
                        stroke: isOrphan ? '#B45309' : '#111111',
                        'stroke-width': isActive ? '2' : '1.5',
                        'stroke-dasharray': isOrphan ? '4 2' : 'none',
                    })
                );

                const countText = createSvgElement('text', {
                    'text-anchor': 'middle',
                    dy: '0.35em',
                    fill: isOrphan ? '#92400E' : isActive ? '#FFFFFF' : '#111111',
                    'font-family': 'JetBrains Mono, ui-monospace, monospace',
                    'font-size': '10',
                    'font-weight': '600',
                    style: 'pointer-events: none;',
                });
                countText.textContent = String(node.total_links ?? 0);
                group.appendChild(countText);

                const labelText = createSvgElement('text', {
                    y: radius + 16,
                    'text-anchor': 'middle',
                    fill: isOrphan ? '#92400E' : '#111111',
                    'font-family': 'Inter, ui-sans-serif, system-ui, sans-serif',
                    'font-size': '11.5',
                    'font-weight': '500',
                    style: 'pointer-events: none;',
                });
                labelText.textContent = node.title;
                group.appendChild(labelText);

                group.addEventListener('pointerdown', (event) => {
                    event.stopPropagation();
                    this.onNodePointerDown(event, node);
                });
                group.addEventListener('mouseenter', () => {
                    this.hoveredId = node.id;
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
            for (const { edge, el } of this.edgeElements.values()) {
                const highlighted = this.isEdgeHighlighted(edge);
                el.setAttribute('stroke', highlighted ? '#111111' : '#D4D4D8');
                el.setAttribute('stroke-width', highlighted ? '1.85' : '1.25');
                el.setAttribute('stroke-opacity', this.hoveredId && !highlighted ? '0.25' : '0.9');
                el.setAttribute('marker-end', highlighted ? 'url(#edge-arrow-active)' : 'url(#edge-arrow)');
            }

            for (const { node, el } of this.nodeElements.values()) {
                const connected = this.isNodeConnected(node.id);
                el.setAttribute('opacity', this.hoveredId && !connected ? '0.3' : '1');
            }
        },

        svgPoint(event) {
            const svg = this.$refs.svg;
            if (!svg) {
                return { x: 0, y: 0 };
            }
            const rect = svg.getBoundingClientRect();
            const scaleX = 1000 / Math.max(rect.width, 1);
            const scaleY = 620 / Math.max(rect.height, 1);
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

            this.draggingNode.x = Math.max(55, Math.min(945, Math.round(pt.x)));
            this.draggingNode.y = Math.max(45, Math.min(565, Math.round(pt.y)));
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

        runForceLayout() {
            if (this.nodes.length === 0) {
                return;
            }

            const width = 1000;
            const height = 620;
            const cx = width / 2;
            const cy = height / 2;

            for (let step = 0; step < 65; step++) {
                const forces = new Map(this.nodes.map((n) => [n.id, { fx: 0, fy: 0 }]));

                for (let i = 0; i < this.nodes.length; i++) {
                    for (let j = i + 1; j < this.nodes.length; j++) {
                        const a = this.nodes[i];
                        const b = this.nodes[j];
                        const dx = b.x - a.x || 1;
                        const dy = b.y - a.y || 1;
                        const dist = Math.max(Math.hypot(dx, dy), 32);
                        const repulse = 14000 / (dist * dist);
                        const rx = (dx / dist) * repulse;
                        const ry = (dy / dist) * repulse;

                        forces.get(a.id).fx -= rx;
                        forces.get(a.id).fy -= ry;
                        forces.get(b.id).fx += rx;
                        forces.get(b.id).fy += ry;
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
                    const ideal = 175;
                    const attract = (dist - ideal) * 0.045;
                    const ax = (dx / dist) * attract;
                    const ay = (dy / dist) * attract;

                    forces.get(source.id).fx += ax;
                    forces.get(source.id).fy += ay;
                    forces.get(target.id).fx -= ax;
                    forces.get(target.id).fy -= ay;
                }

                for (const node of this.nodes) {
                    const f = forces.get(node.id);
                    const targetX = node.is_orphan ? 150 : cx;
                    const targetY = node.is_orphan ? 130 : cy;
                    f.fx += (targetX - node.x) * 0.025;
                    f.fy += (targetY - node.y) * 0.025;

                    node.x = Math.max(70, Math.min(width - 70, node.x + Math.max(-24, Math.min(24, f.fx))));
                    node.y = Math.max(55, Math.min(height - 65, node.y + Math.max(-24, Math.min(24, f.fy))));
                }
            }

            for (const node of this.nodes) {
                node.x = Math.round(node.x);
                node.y = Math.round(node.y);
            }

            this.updatePositions();

            for (const node of this.nodes) {
                this.$wire.updatePagePosition(node.id, node.x, node.y);
            }
        },
    };
}

window.airelKnowledgeGraph = createAirelKnowledgeGraph;

if (window.Alpine) {
    window.Alpine.data('airelKnowledgeGraph', createAirelKnowledgeGraph);
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('airelKnowledgeGraph', createAirelKnowledgeGraph);
});
