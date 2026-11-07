const KEY = 'rm_device';

let cached = null;

// A random id per browser, sent with API calls so the shop can block one device instead of a whole network.
export function deviceId() {
    if (cached) {
        return cached;
    }

    try {
        cached = localStorage.getItem(KEY);

        if (!cached || !/^[A-Za-z0-9-]{16,64}$/.test(cached)) {
            cached = crypto.randomUUID ? crypto.randomUUID() : Array.from(crypto.getRandomValues(new Uint8Array(16)), (b) => b.toString(16).padStart(2, '0')).join('');
            localStorage.setItem(KEY, cached);
        }
    } catch {
        cached = null;
    }

    return cached;
}
