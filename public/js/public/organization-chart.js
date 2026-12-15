/* Bagan Struktur Organisasi: tree builder, grid/tree layout, A* orthogonal router, dan pan/zoom interaktif. */
document.addEventListener('alpine:init', () => {
  const CARD_WIDTH = 280;
  const MIN_CARD_HEIGHT = 132;
  const NODE_SEP = 32;
  const RANK_SEP = 64;
  const MARGIN = 24;

  function organizationMembers(node) {
    return Array.isArray(node.members) && node.members.length > 0
      ? node.members
      : [{ person_name: node.person_name, credentials: node.credentials }];
  }

  function buildOrganizationTree(nodes) {
    if (!Array.isArray(nodes) || nodes.length > 1000) {
      throw new Error('Invalid organization size');
    }
    const byId = new Map(nodes.map((node) => [node.id, node]));
    if (byId.size !== nodes.length) {
      throw new Error('Duplicate organization ID');
    }
    const slots = new Set();
    const branches = new Map();

    for (const node of nodes) {
      if (!Number.isSafeInteger(node.id) || node.id < 1
        || !Number.isSafeInteger(node.order) || node.order < 1
        || typeof node.title !== 'string' || !node.title.trim() || node.title.length > 120
        || typeof node.person_name !== 'string' || node.person_name.length > 160
        || (node.credentials !== null && (typeof node.credentials !== 'string' || node.credentials.length > 160))
        || typeof node.is_active !== 'boolean'
        || (node.parent_id !== null && !byId.has(node.parent_id))) {
        throw new Error('Invalid organization node');
      }

      const members = organizationMembers(node);
      if (members.length < 1 || members.length > 100 || members.some((member) => (
        !member
        || typeof member.person_name !== 'string' || !member.person_name.trim() || member.person_name.length > 160
        || (member.credentials !== null && (typeof member.credentials !== 'string' || member.credentials.length > 160))
      ))) {
        throw new Error('Invalid organization members');
      }

      const lineStyle = node.line_style ?? 'solid';
      if (lineStyle !== 'solid' && lineStyle !== 'dashed') {
        throw new Error('Invalid organization line style');
      }

      const row = node.layout_row ?? null;
      const column = node.layout_column ?? null;
      if ((row === null) !== (column === null)
        || (row !== null && (!Number.isSafeInteger(row) || row < 1 || row > 1000 || !Number.isSafeInteger(column) || column < 1 || column > 9))) {
        throw new Error('Invalid organization position');
      }
      if (row !== null) {
        const slot = `${row}:${column}`;
        if (slots.has(slot)) {
          throw new Error('Duplicate organization position');
        }
        slots.add(slot);
      }

      const seen = new Set([node.id]);
      let current = node;
      let parent = node.parent_id;
      let active = node.is_active;
      let minDelta = 0;
      while (parent !== null) {
        if (seen.has(parent)) {
          throw new Error('Organization contains a cycle');
        }
        seen.add(parent);
        const ancestor = byId.get(parent);
        minDelta += (current.line_style ?? 'solid') === 'dashed' ? 0 : 1;
        if (row !== null && row < (ancestor.layout_row ?? 1) + minDelta) {
          throw new Error('Organization position inverts hierarchy');
        }
        active = active && ancestor.is_active;
        current = ancestor;
        parent = ancestor.parent_id;
      }

      if (active) {
        branches.set(node.id, { ...node, line_style: lineStyle, members, layout_row: row, layout_column: column, children: [] });
      }
    }

    const roots = [];
    for (const branch of branches.values()) {
      if (branch.parent_id === null) {
        roots.push(branch);
      } else {
        branches.get(branch.parent_id).children.push(branch);
      }
    }

    function sortSiblings(siblings) {
      siblings.sort((a, b) => a.order - b.order || a.id - b.id);
      for (const branch of siblings) {
        sortSiblings(branch.children);
      }
    }
    sortSiblings(roots);
    return roots;
  }

  function crossesRectangle(a, b, box) {
    return a.x === b.x
      ? a.x > box.x && a.x < box.x + box.width && Math.max(a.y, b.y) > box.y && Math.min(a.y, b.y) < box.y + box.height
      : a.y > box.y && a.y < box.y + box.height && Math.max(a.x, b.x) > box.x && Math.min(a.x, b.x) < box.x + box.width;
  }

  function simplifyPath(points) {
    const result = [];
    for (const point of points) {
      const last = result[result.length - 1];
      if (last && last.x === point.x && last.y === point.y) {
        continue;
      }
      const previous = result[result.length - 2];
      if (previous && last && ((previous.x === last.x && last.x === point.x) || (previous.y === last.y && last.y === point.y))) {
        result.pop();
      }
      result.push(point);
    }
    return result;
  }

  function routeOrthogonal(start, end, rectangles) {
    const boxes = rectangles.map((box) => ({
      x: box.x - 12,
      y: box.y - 12,
      width: box.width + 24,
      height: box.height + 24,
    }));
    const clear = (a, b) => !boxes.some((box) => crossesRectangle(a, b, box));
    const candidates = [
      [start, { x: start.x, y: end.y }, end],
      [start, { x: end.x, y: start.y }, end],
    ];
    for (const candidate of candidates) {
      if (candidate.slice(1).every((point, index) => clear(candidate[index], point))) {
        return simplifyPath(candidate);
      }
    }

    const xs = [...new Set([start.x, end.x, ...boxes.flatMap((box) => [box.x, box.x + box.width])])].sort((a, b) => a - b);
    const ys = [...new Set([start.y, end.y, ...boxes.flatMap((box) => [box.y, box.y + box.height])])].sort((a, b) => a - b);
    const index = (x, y) => y * xs.length + x;
    const point = (id) => ({ x: xs[id % xs.length], y: ys[Math.floor(id / xs.length)] });
    const first = index(xs.indexOf(start.x), ys.indexOf(start.y));
    const last = index(xs.indexOf(end.x), ys.indexOf(end.y));
    const distances = new Map([[first * 3, 0]]);
    const previous = new Map();
    const pending = new Set([first * 3]);
    let finalState;

    while (pending.size) {
      let current = -1;
      let score = Infinity;
      for (const state of pending) {
        const p = point(Math.floor(state / 3));
        const estimate = distances.get(state) + Math.abs(p.x - end.x) + Math.abs(p.y - end.y);
        if (estimate < score) {
          current = state;
          score = estimate;
        }
      }
      pending.delete(current);
      const id = Math.floor(current / 3);
      if (id === last) {
        finalState = current;
        break;
      }
      const x = id % xs.length;
      const y = Math.floor(id / xs.length);
      const a = point(id);
      for (const [nx, ny, direction] of [[x - 1, y, 1], [x + 1, y, 1], [x, y - 1, 2], [x, y + 1, 2]]) {
        if (nx < 0 || ny < 0 || nx >= xs.length || ny >= ys.length) {
          continue;
        }
        const nextId = index(nx, ny);
        const b = point(nextId);
        if (!clear(a, b)) {
          continue;
        }
        const state = nextId * 3 + direction;
        const distance = distances.get(current) + Math.abs(a.x - b.x) + Math.abs(a.y - b.y) + (current % 3 && current % 3 !== direction ? 28 : 0);
        if (distance < (distances.get(state) ?? Infinity)) {
          distances.set(state, distance);
          previous.set(state, current);
          pending.add(state);
        }
      }
    }

    if (finalState === undefined) {
      return simplifyPath([start, { x: start.x, y: end.y }, end]);
    }
    const path = [];
    for (let state = finalState; state !== undefined; state = previous.get(state)) {
      path.push(point(Math.floor(state / 3)));
    }
    return simplifyPath(path.reverse());
  }

  function placeTree(roots, byId) {
    const widths = new Map();
    const depths = new Map();
    const rowHeights = new Map();

    function measure(branch, depth) {
      const id = String(branch.id);
      const node = byId.get(id);
      depths.set(id, depth);
      rowHeights.set(depth, Math.max(rowHeights.get(depth) ?? 0, node.layoutHeight));

      if (!branch.children.length) {
        widths.set(id, CARD_WIDTH);
        return CARD_WIDTH;
      }
      let total = 0;
      branch.children.forEach((child, idx) => {
        if (idx > 0) {
          total += NODE_SEP;
        }
        total += measure(child, depth + 1);
      });
      const width = Math.max(CARD_WIDTH, total);
      widths.set(id, width);
      return width;
    }

    for (const root of roots) {
      measure(root, 0);
    }

    const rowY = new Map();
    let currentY = MARGIN;
    const maxDepth = Math.max(0, ...rowHeights.keys());
    for (let depth = 0; depth <= maxDepth; depth++) {
      rowY.set(depth, currentY);
      currentY += (rowHeights.get(depth) ?? MIN_CARD_HEIGHT) + RANK_SEP;
    }

    function position(branch, leftX) {
      const id = String(branch.id);
      const node = byId.get(id);
      const subtreeWidth = widths.get(id);
      const depth = depths.get(id);
      node.position = {
        x: leftX + (subtreeWidth - CARD_WIDTH) / 2,
        y: rowY.get(depth),
      };

      let childX = leftX;
      const childrenTotalWidth = branch.children.reduce(
        (sum, child, idx) => sum + (idx > 0 ? NODE_SEP : 0) + widths.get(String(child.id)),
        0,
      );
      if (childrenTotalWidth < subtreeWidth) {
        childX += (subtreeWidth - childrenTotalWidth) / 2;
      }
      for (const child of branch.children) {
        position(child, childX);
        childX += widths.get(String(child.id)) + NODE_SEP;
      }
    }

    let cursorX = MARGIN;
    for (const root of roots) {
      position(root, cursorX);
      cursorX += widths.get(String(root.id)) + NODE_SEP;
    }
  }

  function placeGrid(nodes) {
    const slots = new Map();
    const occupied = new Set();
    for (const node of nodes) {
      const { layout_row: row, layout_column: column } = node.positionData;
      if (row != null && column != null) {
        slots.set(node.id, { row, column });
        occupied.add(`${row}:${column}`);
      }
    }
    const siblings = new Map();
    for (const node of nodes) {
      const parent = node.positionData.parent_id;
      siblings.set(parent, [...(siblings.get(parent) ?? []), node]);
    }
    const lastAutomaticColumn = new Map();
    for (const node of nodes) {
      if (slots.has(node.id)) {
        continue;
      }
      const parent = slots.get(String(node.positionData.parent_id));
      const row = (parent?.row ?? 0) + 1;
      const group = siblings.get(node.positionData.parent_id);
      const preferred = Math.max(
        (parent?.column ?? 5) + 2 * group.indexOf(node) - (group.length - 1),
        (lastAutomaticColumn.get(node.positionData.parent_id) ?? -Infinity) + 1,
      );
      let column = preferred;
      for (let offset = 0; occupied.has(`${row}:${column}`); offset++) {
        column = preferred + offset + 1;
      }
      slots.set(node.id, { row, column });
      occupied.add(`${row}:${column}`);
      lastAutomaticColumn.set(node.positionData.parent_id, column);
    }

    const rowHeights = new Map();
    const columnsByRow = new Map();
    const nodesByRow = new Map();
    for (const node of nodes) {
      const slot = slots.get(node.id);
      nodesByRow.set(slot.row, [...(nodesByRow.get(slot.row) ?? []), node]);
      rowHeights.set(slot.row, Math.max(rowHeights.get(slot.row) ?? 0, node.layoutHeight));
      columnsByRow.set(slot.row, [...(columnsByRow.get(slot.row) ?? []), slot.column]);
    }

    let pitch = 180;
    for (const columns of columnsByRow.values()) {
      columns.sort((a, b) => a - b);
      for (let i = 1; i < columns.length; i++) {
        pitch = Math.max(pitch, 336 / (columns[i] - columns[i - 1]));
      }
    }

    const minColumn = Math.min(...Array.from(slots.values(), (slot) => slot.column));
    const rowY = new Map();
    let y = MARGIN;
    const maxRow = Math.max(...rowHeights.keys());
    for (let row = 1; row <= maxRow; row++) {
      rowY.set(row, y);
      const top = nodesByRow.get(row);
      const middle = nodesByRow.get(row + 1);
      const bottom = nodesByRow.get(row + 2);
      if (top?.length === 1 && middle?.length === 1 && bottom?.length === 1) {
        const a = slots.get(top[0].id);
        const b = slots.get(middle[0].id);
        const c = slots.get(bottom[0].id);
        const sameParent = top[0].positionData.parent_id === middle[0].positionData.parent_id
          && top[0].positionData.parent_id === bottom[0].positionData.parent_id;
        const bottomY = y + top[0].layoutHeight + 48;
        const middleY = (y + top[0].layoutHeight / 2 + bottomY + bottom[0].layoutHeight / 2) / 2 - middle[0].layoutHeight / 2;
        if (sameParent && a.column === c.column && Math.abs(a.column - b.column) * pitch >= 312 && middleY >= y) {
          rowY.set(row + 1, middleY);
          rowY.set(row + 2, bottomY);
          y = Math.max(bottomY + bottom[0].layoutHeight, middleY + middle[0].layoutHeight) + 48;
          row += 2;
          continue;
        }
      }

      const rowNodes = nodesByRow.get(row) ?? [];
      const hasMultiBranch = rowNodes.some((node) => {
        const verticalChildren = node.positionData.children.filter((child) => {
          const childSlot = slots.get(String(child.id));
          return childSlot && childSlot.row > row;
        });
        return verticalChildren.length > 1;
      });
      const rowGap = hasMultiBranch ? 96 : (row === 1 ? 72 : 44);
      y += (rowHeights.get(row) ?? 64) + rowGap;
    }

    for (const node of nodes) {
      const slot = slots.get(node.id);
      node.position = { x: MARGIN + (slot.column - minColumn) * pitch, y: rowY.get(slot.row) };
    }
  }

  function layoutOrganization(roots, heights = new Map()) {
    const nodes = [];
    const edges = [];

    function visit(branch) {
      const id = String(branch.id);
      const members = organizationMembers(branch);
      const height = heights.get(id) ?? Math.max(MIN_CARD_HEIGHT, 86 + members.length * 28);
      nodes.push({
        id,
        position: { x: 0, y: 0 },
        width: CARD_WIDTH,
        layoutHeight: height,
        positionData: branch,
        members,
      });
      for (const child of branch.children) {
        visit(child);
        edges.push({ id: `${id}-${child.id}`, source: id, target: String(child.id), lineStyle: child.line_style ?? 'solid', path: '' });
      }
    }

    for (const root of roots) {
      visit(root);
    }

    const byId = new Map(nodes.map((node) => [node.id, node]));
    const hasGrid = nodes.some((node) => node.positionData.layout_row != null);
    if (hasGrid) {
      placeGrid(nodes);
    } else {
      placeTree(roots, byId);
    }

    const rectangles = nodes.map((node) => ({
      x: node.position.x,
      y: node.position.y,
      width: node.width,
      height: node.layoutHeight,
    }));

    for (const edge of edges) {
      const source = byId.get(edge.source);
      const target = byId.get(edge.target);
      const sameRow = (source.positionData.layout_row != null && source.positionData.layout_row === target.positionData.layout_row)
        || Math.abs(source.position.y - target.position.y) < 2;

      if (sameRow) {
        const midY = Math.round((source.position.y + source.layoutHeight / 2 + target.position.y + target.layoutHeight / 2) / 2);
        const start = target.position.x < source.position.x
          ? { x: source.position.x, y: midY }
          : { x: source.position.x + source.width, y: midY };
        const end = target.position.x < source.position.x
          ? { x: target.position.x + target.width, y: midY }
          : { x: target.position.x, y: midY };
        const points = simplifyPath([start, end]);
        edge.path = points.map((pt, i) => `${i ? 'L' : 'M'} ${pt.x} ${pt.y}`).join(' ');
        continue;
      }

      const siblings = source.positionData.children
        .map((child) => byId.get(String(child.id)))
        .filter((child) => Math.abs(child.position.y - source.position.y) >= 2);
      const staggered = hasGrid && siblings.length > 1 && new Set(siblings.map((c) => c.position.y)).size > 1;
      const departmentBus = hasGrid
        && siblings.length > 1
        && new Set(siblings.map((c) => c.position.y)).size === 1
        && target.position.y > source.position.y + source.layoutHeight + 100;

      const start = departmentBus
        ? { x: source.position.x + source.width, y: source.position.y + source.layoutHeight / 2 }
        : { x: source.position.x + source.width / 2, y: source.position.y + source.layoutHeight };
      const end = { x: target.position.x + target.width / 2, y: target.position.y };
      const midY = Math.round((start.y + end.y) / 2);
      const exit = departmentBus ? { x: start.x + 16, y: start.y } : { x: start.x, y: Math.min(start.y + 20, midY) };
      const entry = { x: end.x, y: departmentBus ? end.y - 32 : midY };

      const bus = [{ x: exit.x, y: entry.y }, entry];
      const trunk = [exit, { x: start.x, y: entry.y }, entry];
      let points;

      if (staggered && trunk.slice(1).every((pt, i) => !rectangles.some((box) => crossesRectangle(trunk[i], pt, {
        x: box.x - 12,
        y: box.y - 12,
        width: box.width + 24,
        height: box.height + 24,
      })))) {
        points = simplifyPath([start, ...trunk, end]);
      } else if (departmentBus && [exit, ...bus].slice(1).every((pt, i) => !rectangles.some((box) => crossesRectangle([exit, ...bus][i], pt, {
        x: box.x - 12,
        y: box.y - 12,
        width: box.width + 24,
        height: box.height + 24,
      })))) {
        points = simplifyPath([start, exit, ...bus, end]);
      } else {
        points = simplifyPath([start, ...routeOrthogonal(exit, entry, rectangles), end]);
      }

      edge.path = points.map((pt, i) => `${i ? 'L' : 'M'} ${pt.x} ${pt.y}`).join(' ');
    }

    let minX = Infinity;
    let minY = Infinity;
    let maxX = -Infinity;
    let maxY = -Infinity;
    for (const node of nodes) {
      minX = Math.min(minX, node.position.x);
      minY = Math.min(minY, node.position.y);
      maxX = Math.max(maxX, node.position.x + node.width);
      maxY = Math.max(maxY, node.position.y + node.layoutHeight);
    }

    return {
      nodes,
      edges,
      bounds: nodes.length
        ? { minX, minY, width: Math.max(1, maxX - minX), height: Math.max(1, maxY - minY) }
        : { minX: 0, minY: 0, width: 1, height: 1 },
    };
  }

  Alpine.data('organizationChart', (rawNodes = [], preview = false) => {
    let resizeObserver = null;
    let roots = [];
    let bounds = { minX: 0, minY: 0, width: 1, height: 1 };
    let dragging = false;
    let dragStartX = 0;
    let dragStartY = 0;
    let startTx = 0;
    let startTy = 0;

    return {
      nodes: [],
      edges: [],
      scale: 1,
      tx: 0,
      ty: 0,
      isDragging: false,
      failed: false,

      init() {
        try {
          const source = preview
            ? rawNodes.map((node) => ({ ...node, is_active: true }))
            : rawNodes;
          roots = buildOrganizationTree(source);

          if (preview) {
            const inactive = new Set(rawNodes.filter((n) => !n.is_active).map((n) => n.id));
            const labelInactive = (branches) => {
              for (const branch of branches) {
                if (inactive.has(branch.id)) {
                  branch.title += ' (Nonaktif)';
                }
                labelInactive(branch.children);
              }
            };
            labelInactive(roots);
          }

          const initial = layoutOrganization(roots);
          this.nodes = initial.nodes;
          this.edges = initial.edges;
          bounds = initial.bounds;

          this.$nextTick(() => {
            const heights = new Map();
            const cards = this.$refs.stage?.querySelectorAll('[data-org-node-id]') ?? [];
            cards.forEach((card) => {
              const id = card.getAttribute('data-org-node-id');
              if (id && card.offsetHeight > 0) {
                heights.set(id, card.offsetHeight);
              }
            });

            if (heights.size > 0) {
              const refined = layoutOrganization(roots, heights);
              this.nodes = refined.nodes;
              this.edges = refined.edges;
              bounds = refined.bounds;
            }

            requestAnimationFrame(() => this.fitView());
          });

          const canvas = this.$refs.canvas;
          if (canvas && typeof ResizeObserver !== 'undefined') {
            resizeObserver = new ResizeObserver(() => {
              if (!canvas.isConnected) {
                return;
              }
              this.fitView();
            });
            resizeObserver.observe(canvas);
          }
        } catch {
          this.failed = true;
        }
      },

      destroy() {
        resizeObserver?.disconnect();
        resizeObserver = null;
      },

      get stageStyle() {
        return `transform: translate(${this.tx}px, ${this.ty}px) scale(${this.scale});`;
      },

      get edgesSvg() {
        return this.edges
          .map((edge) => {
            const dashedAttrs = edge.lineStyle === 'dashed'
              ? ' class="org-edge--dashed" stroke-dasharray="6 4"'
              : '';
            return `<path${dashedAttrs} d="${edge.path}"></path>`;
          })
          .join('');
      },

      fitView() {
        const canvas = this.$refs.canvas;
        if (!canvas || !this.nodes.length) {
          return;
        }
        const vw = canvas.clientWidth;
        const vh = canvas.clientHeight;
        if (vw <= 0 || vh <= 0) {
          return;
        }
        const padX = vw < 640 ? 12 : 24;
        const padY = vw < 640 ? 12 : 20;
        const fitScale = Math.min(
          Math.max(1, vw - padX * 2) / bounds.width,
          Math.max(1, vh - padY * 2) / bounds.height,
        );
        this.scale = Math.max(0.15, Math.min(1.05, fitScale));
        this.tx = (vw - bounds.width * this.scale) / 2 - bounds.minX * this.scale;
        this.ty = (vh - bounds.height * this.scale) / 2 - bounds.minY * this.scale;
      },

      zoomBy(factor) {
        const canvas = this.$refs.canvas;
        const nextScale = Math.max(0.15, Math.min(2, this.scale * factor));
        if (!canvas) {
          this.scale = nextScale;
          return;
        }
        const cx = canvas.clientWidth / 2;
        const cy = canvas.clientHeight / 2;
        const ratio = nextScale / this.scale;
        this.tx = cx - (cx - this.tx) * ratio;
        this.ty = cy - (cy - this.ty) * ratio;
        this.scale = nextScale;
      },

      zoomIn() {
        this.zoomBy(1.2);
      },

      zoomOut() {
        this.zoomBy(1 / 1.2);
      },

      onPointerDown(event) {
        if (event.button !== 0 && event.pointerType === 'mouse') {
          return;
        }
        dragging = true;
        this.isDragging = true;
        dragStartX = event.clientX;
        dragStartY = event.clientY;
        startTx = this.tx;
        startTy = this.ty;
        event.currentTarget.setPointerCapture?.(event.pointerId);
      },

      onPointerMove(event) {
        if (!dragging) {
          return;
        }
        this.tx = startTx + (event.clientX - dragStartX);
        this.ty = startTy + (event.clientY - dragStartY);
      },

      onPointerUp(event) {
        if (!dragging) {
          return;
        }
        dragging = false;
        this.isDragging = false;
        event.currentTarget.releasePointerCapture?.(event.pointerId);
      },
    };
  });
});
