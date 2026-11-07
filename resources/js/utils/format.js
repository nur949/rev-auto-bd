export function money(value) {
    return '৳' + Number(value || 0).toLocaleString('en-IN');
}

export function date(value, withTime = false) {
    if (!value) {
        return '';
    }

    return new Date(value).toLocaleString('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        ...(withTime ? { hour: '2-digit', minute: '2-digit' } : {}),
    });
}

export const statusColors = {
    pending: 'yellow',
    confirmed: 'blue',
    shipped: 'purple',
    delivered: 'green',
    cancelled: 'red',
};

export const placeholder = '/images/placeholder.jpg';

export function onImageError(event) {
    if (!event.target.src.endsWith(placeholder)) {
        event.target.src = placeholder;
    }
}

// Imported product names are often typed in capitals. Shout-case names are shown in title case, while part codes,
// grades and acronyms (5W-30, ATF, WS, LL, 4L) keep their capitals. Names already in mixed case are left alone.
const ACRONYMS = new Set(["ATF", "CVT", "OAT", "DOT", "LED", "USB", "OEM", "SUV", "HID", "PCV", "ABS", "CNG", "LPG"]);
const SMALL_WORDS = new Set(["OF", "IN", "TO", "ON", "BY", "AT", "OR", "AN", "AS", "IS", "IT", "MY", "UP", "NO", "SO", "DO", "GO", "WE", "BE"]);

function wordCase(word) {
    const upper = word.toUpperCase();

    if (/^\d+(ML|G|KG|MM|CM|PCS)$/.test(upper)) {
        return word.toLowerCase();
    }

    if (/^[A-Z]{3,}\d+$/.test(upper)) {
        return upper.charAt(0) + upper.slice(1).toLowerCase();
    }

    if (/\d/.test(upper) || ACRONYMS.has(upper) || (upper.length === 2 && !SMALL_WORDS.has(upper))) {
        return upper;
    }

    return upper.charAt(0) + upper.slice(1).toLowerCase();
}

export function displayName(name) {
    if (!name || name !== name.toUpperCase()) {
        return name;
    }

    return name.replace(/[A-Za-z0-9][^\s/()&,+-]*/g, wordCase);
}
