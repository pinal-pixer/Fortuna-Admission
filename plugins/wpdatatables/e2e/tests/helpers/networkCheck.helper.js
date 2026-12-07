export async function isReachable(url, timeoutMs = 5000) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), timeoutMs);

    try {
        const res = await fetch(url, { method: 'GET', signal: controller.signal });
        return res.ok || res.status < 500;
    } catch {
        return false;
    } finally {
        clearTimeout(timer);
    }
}
