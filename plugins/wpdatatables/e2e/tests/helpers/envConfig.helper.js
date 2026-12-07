export const BASE_URL = process.env.BASE_URL || 'http://wpdatatables.test';
export const ADMIN_URL = `${BASE_URL}/wp-admin/`;
export const LOGIN_URL = `${BASE_URL}/wp-login.php`;
export const BASE_URL_REGEX = new RegExp(BASE_URL.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'));

// The wpDataTables data-source wizard fetches JSON/XML URLs server-side (PHP inside the
// container), which can't resolve a custom local domain like wpdatatables.test — only the
// browser can, via the host's /etc/hosts + Traefik. Use this for URLs the plugin itself fetches.
export const INTERNAL_BASE_URL = process.env.INTERNAL_BASE_URL || 'http://localhost';
