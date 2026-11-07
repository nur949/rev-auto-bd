// Thin wrappers so pages never break when the pixel is off or blocked.
function fbq(...args) {
    if (typeof window.fbq === 'function') {
        window.fbq(...args);
    }
}

function contents(items) {
    return items.map((item) => ({ id: String(item.id ?? item.product_id), quantity: item.quantity ?? 1 }));
}

export function trackPageView() {
    fbq('track', 'PageView');
}

export function trackViewContent(product) {
    fbq('track', 'ViewContent', { content_ids: [String(product.id)], content_name: product.name, content_type: 'product', value: product.price, currency: 'BDT' });
}

export function trackAddToCart(product, quantity) {
    fbq('track', 'AddToCart', { content_ids: [String(product.id)], content_name: product.name, content_type: 'product', value: product.price * quantity, currency: 'BDT' });
}

export function trackInitiateCheckout(items, value) {
    fbq('track', 'InitiateCheckout', { contents: contents(items), content_type: 'product', num_items: items.length, value, currency: 'BDT' });
}

// The event id matches the server side Conversions API event, so Meta counts the sale once.
export function trackPurchase(order) {
    fbq('track', 'Purchase', {
        contents: contents(order.items || []),
        content_type: 'product',
        value: order.total,
        currency: 'BDT',
    }, { eventID: order.order_number });
}
