import DOMPurify from 'dompurify';

/**
 * Mirrors config/shop.php. The server recalculates totals when an order is placed.
 */
export const shippingZones = {
    inside_dhaka: { label: 'Inside Dhaka', cost: 80 },
    nearby_dhaka: { label: 'Near Dhaka', cost: 100 },
    outside_dhaka: { label: 'Outside Dhaka', cost: 130 },
};

export const freeShippingOver = 5000;

const insideDhakaDistricts = ['Dhaka'];
const nearbyDhakaDistricts = ['Gazipur', 'Narayanganj', 'Munshiganj', 'Manikganj', 'Narsingdi'];

export const divisions = {
    Dhaka: ['Dhaka', 'Faridpur', 'Gazipur', 'Gopalganj', 'Kishoreganj', 'Madaripur', 'Manikganj', 'Munshiganj', 'Narayanganj', 'Narsingdi', 'Rajbari', 'Shariatpur', 'Tangail'],
    Chattogram: ['Bandarban', 'Brahmanbaria', 'Chandpur', 'Chattogram', "Cox's Bazar", 'Cumilla', 'Feni', 'Khagrachhari', 'Lakshmipur', 'Noakhali', 'Rangamati'],
    Rajshahi: ['Bogura', 'Chapai Nawabganj', 'Joypurhat', 'Naogaon', 'Natore', 'Pabna', 'Rajshahi', 'Sirajganj'],
    Khulna: ['Bagerhat', 'Chuadanga', 'Jashore', 'Jhenaidah', 'Khulna', 'Kushtia', 'Magura', 'Meherpur', 'Narail', 'Satkhira'],
    Barishal: ['Barguna', 'Barishal', 'Bhola', 'Jhalokati', 'Patuakhali', 'Pirojpur'],
    Sylhet: ['Habiganj', 'Moulvibazar', 'Sunamganj', 'Sylhet'],
    Rangpur: ['Dinajpur', 'Gaibandha', 'Kurigram', 'Lalmonirhat', 'Nilphamari', 'Panchagarh', 'Rangpur', 'Thakurgaon'],
    Mymensingh: ['Jamalpur', 'Mymensingh', 'Netrokona', 'Sherpur'],
};

// Same rule as App\Enums\ShippingZone::forDistrict(); the server recalculates the charge either way.
export function zoneForDistrict(district) {
    if (!district) {
        return null;
    }

    if (insideDhakaDistricts.includes(district)) {
        return 'inside_dhaka';
    }

    return nearbyDhakaDistricts.includes(district) ? 'nearby_dhaka' : 'outside_dhaka';
}

const DISTRICT_KEY = 'rm_district';

// The district picked on a product page or at checkout is remembered, so the delivery charge is shown up front next time.
export function savedDistrict() {
    try {
        const district = localStorage.getItem(DISTRICT_KEY);

        return Object.values(divisions).flat().includes(district) ? district : '';
    } catch {
        return '';
    }
}

export function saveDistrict(district) {
    try {
        district ? localStorage.setItem(DISTRICT_KEY, district) : localStorage.removeItem(DISTRICT_KEY);
    } catch {
        // Private mode: the customer just picks it again next time.
    }
}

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
