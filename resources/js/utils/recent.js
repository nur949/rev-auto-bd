// Recently viewed products live in this browser only, as small snapshots, so Home can show them without a request.
const RECENT_KEY = 'rm_recent';
const RECENT_LIMIT = 10;
const FIELDS = ['id', 'slug', 'name', 'image', 'price', 'regular_price', 'discount_percent', 'has_price', 'in_stock', 'stock'];

export function recentProducts() {
    try {
        const items = JSON.parse(localStorage.getItem(RECENT_KEY));

        return Array.isArray(items) ? items.filter((item) => item?.slug) : [];
    } catch {
        return [];
    }
}

export function rememberViewed(product) {
    if (!product?.slug) {
        return;
    }

    const snapshot = Object.fromEntries(FIELDS.map((field) => [field, product[field] ?? null]));
    const items = [snapshot, ...recentProducts().filter((item) => item.slug !== product.slug)].slice(0, RECENT_LIMIT);

    try {
        localStorage.setItem(RECENT_KEY, JSON.stringify(items));
    } catch {
        // Private mode or full storage: the row just stays empty.
    }
}
