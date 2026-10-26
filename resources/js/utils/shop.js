import DOMPurify from 'dompurify';

/**
 * Mirrors config/shop.php. The server recalculates totals when an order is placed.
 */
export const shippingZones = {
    inside_dhaka: { label: 'Inside Dhaka', cost: 70 },
    outside_dhaka: { label: 'Outside Dhaka', cost: 130 },
};

export const freeShippingOver = 5000;

export function shippingCost(zone, subtotal) {
    if (subtotal >= freeShippingOver) {
        return 0;
    }

    return shippingZones[zone]?.cost ?? 0;
}

export function safeHtml(html) {
    return DOMPurify.sanitize(html || '', { FORBID_TAGS: ['style', 'form', 'input'], FORBID_ATTR: ['style'] });
}
