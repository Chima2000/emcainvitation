const clamp = (value, min, max) => Math.min(max, Math.max(min, value));
const round = (value) => Math.round(value * 2) / 2;

const RESIZE_HANDLES = [
    { edge: 'n', label: 'Resize top' },
    { edge: 'e', label: 'Resize right' },
    { edge: 's', label: 'Resize bottom' },
    { edge: 'w', label: 'Resize left' },
    { edge: 'ne', label: 'Resize top right' },
    { edge: 'nw', label: 'Resize top left' },
    { edge: 'se', label: 'Resize bottom right' },
    { edge: 'sw', label: 'Resize bottom left' },
];

const ensureResizeHandles = (node) => {
    RESIZE_HANDLES.forEach(({ edge, label }) => {
        if (node.querySelector(`[data-slot-resize="${edge}"]`)) {
            return;
        }

        const handle = document.createElement('button');
        handle.type = 'button';
        handle.className = `jp-card__slot-resize jp-card__slot-resize--${edge}`;
        handle.dataset.slotResize = edge;
        handle.setAttribute('aria-label', label);
        handle.tabIndex = -1;
        node.appendChild(handle);
    });
};

const measuredHeightPercent = (node, cardHeight) => {
    if (!cardHeight) {
        return 8;
    }

    return round(clamp((node.getBoundingClientRect().height / cardHeight) * 100, 4, 100));
};

const applyResize = (origin, edge, deltaX, deltaY) => {
    let { top, left, width, height } = origin;
    const right = left + width;
    const bottom = top + height;

    if (edge.includes('e')) {
        width = round(clamp(origin.width + deltaX, 10, 100 - left));
    }

    if (edge.includes('s')) {
        height = round(clamp(origin.height + deltaY, 4, 100 - top));
    }

    if (edge.includes('w')) {
        const nextLeft = round(clamp(origin.left + deltaX, 0, right - 10));
        width = round(clamp(right - nextLeft, 10, 100));
        left = nextLeft;
    }

    if (edge.includes('n')) {
        const nextTop = round(clamp(origin.top + deltaY, 0, bottom - 4));
        height = round(clamp(bottom - nextTop, 4, 100));
        top = nextTop;
    }

    return { top, left, width, height };
};

/**
 * Attach move + multi-edge resize interactions to invitation card text slots.
 *
 * @param {{
 *   preview: HTMLElement,
 *   getSlots: () => Record<string, {top:number,left:number,width:number,align:string,height?:number}>,
 *   setSlots: (slots: Record<string, {top:number,left:number,width:number,align:string,height?:number}>) => void,
 *   onChange: () => void,
 *   selectSlot?: (key: string) => void,
 * }} options
 */
export const bindCardSlotInteractions = ({ preview, getSlots, setSlots, onChange, selectSlot }) => {
    const paintHandles = () => {
        preview?.querySelectorAll('[data-card-slot]').forEach((node) => ensureResizeHandles(node));
    };

    if (!preview || preview.dataset.slotInteractions === '1') {
        paintHandles();

        return { paintHandles };
    }

    preview.dataset.slotInteractions = '1';
    let drag = null;

    const onPointerMove = (event) => {
        if (!drag || event.pointerId !== drag.pointerId) {
            return;
        }

        const slots = getSlots();
        const current = slots[drag.key];

        if (!current) {
            return;
        }

        const deltaX = ((event.clientX - drag.startX) / drag.width) * 100;
        const deltaY = ((event.clientY - drag.startY) / drag.height) * 100;

        if (drag.mode === 'resize') {
            const next = applyResize(drag.origin, drag.edge, deltaX, deltaY);
            const resized = {
                ...current,
                top: next.top,
                left: next.left,
                width: next.width,
            };

            if (drag.edge.includes('n') || drag.edge.includes('s') || typeof current.height === 'number') {
                resized.height = next.height;
            }

            slots[drag.key] = resized;
        } else {
            const maxLeft = round(clamp(100 - current.width, 0, 90));
            const maxTop = round(clamp(100 - (current.height ?? 5), 0, 95));
            slots[drag.key] = {
                ...current,
                top: round(clamp(drag.origin.top + deltaY, 0, maxTop)),
                left: round(clamp(drag.origin.left + deltaX, 0, maxLeft)),
            };
        }

        setSlots({ ...slots });
        onChange();
    };

    const endDrag = (event) => {
        if (!drag || event.pointerId !== drag.pointerId) {
            return;
        }

        drag = null;
        document.removeEventListener('pointermove', onPointerMove);
        document.removeEventListener('pointerup', endDrag);
        document.removeEventListener('pointercancel', endDrag);
    };

    paintHandles();

    preview.querySelectorAll('[data-card-slot]').forEach((node) => {
        node.addEventListener('pointerdown', (event) => {
            if (event.button !== undefined && event.button !== 0) {
                return;
            }

            const key = node.dataset.cardSlot;
            const slots = getSlots();

            if (!key || !slots[key]) {
                return;
            }

            event.preventDefault();
            selectSlot?.(key);

            const rect = preview.getBoundingClientRect();
            const handle = event.target.closest('[data-slot-resize]');
            const edge = handle?.dataset.slotResize || null;
            const slot = slots[key];
            const originHeight = typeof slot.height === 'number'
                ? slot.height
                : measuredHeightPercent(node, rect.height);

            drag = {
                key,
                mode: edge ? 'resize' : 'move',
                edge,
                startX: event.clientX,
                startY: event.clientY,
                origin: {
                    top: slot.top,
                    left: slot.left,
                    width: slot.width,
                    height: originHeight,
                },
                width: rect.width || 1,
                height: rect.height || 1,
                pointerId: event.pointerId,
            };

            document.addEventListener('pointermove', onPointerMove);
            document.addEventListener('pointerup', endDrag);
            document.addEventListener('pointercancel', endDrag);

            try {
                node.setPointerCapture(event.pointerId);
            } catch (error) {
                // Capture is optional; document listeners still track the drag.
            }
        });
    });

    return { paintHandles };
};
