// Product data already on screen (cards, deal rows) is kept here when a product link is clicked,
// so the product page can paint name, price and photo at once while the full details load.
const previews = new Map();

export function rememberProduct(product) {
    if (product?.slug) {
        previews.set(product.slug, product);
    }
}

export function previewFor(slug) {
    return previews.get(slug) || null;
}
