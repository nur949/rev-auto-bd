// Filled by resources/views/app.blade.php from the admin settings. The fallbacks only matter if that script is missing.
const defaults = {
    name: 'Rev Auto BD',
    hotline_display: '01878-740480',
    hotline_tel: '+8801878740480',
    whatsapp: '8801878740480',
    whatsapp_display: '01878-740480',
    email: 'revautobd@gmail.com',
    address: '',
    office_hours: '10am to 10pm',
    social: {},
    shipping: {
        inside_dhaka: { label: 'Inside Dhaka', cost: 60 },
        outside_dhaka: { label: 'Outside Dhaka', cost: 130 },
    },
    inside_dhaka_districts: ['Dhaka'],
    free_shipping_over: 5000,
    fb_pixel_id: null,
    footer_pages: [],
};

export const store = { ...defaults, ...(window.__SHOP__ || {}) };

export function whatsappLink(text = '') {
    return `https://wa.me/${store.whatsapp}${text ? `?text=${encodeURIComponent(text)}` : ''}`;
}
