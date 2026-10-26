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

// Product copy is pasted from supplier listings full of emoji. The store shows none, so they are dropped
// at render time and the stored text stays untouched. (c), (r) and TM are pictographic too, so they are kept.
const EMOJI = /(?![©®™])\p{Extended_Pictographic}[️‍]*/gu;

export function safeHtml(html) {
    const clean = DOMPurify.sanitize(html || '', { FORBID_TAGS: ['style', 'form', 'input'], FORBID_ATTR: ['style'] });

    return clean.replace(EMOJI, '');
}
