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
