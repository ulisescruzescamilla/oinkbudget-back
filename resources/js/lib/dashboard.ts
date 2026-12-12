/**
 * The dashboard is served by the Filament panel, so Wayfinder does not
 * generate a typed route for it.
 */
export const dashboard = () => ({ url: '/dashboard', method: 'get' as const });
