import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

const reverbKey = import.meta.env.VITE_REVERB_APP_KEY;

if (reverbKey) {
    const authMeta = document.querySelector('meta[name="broadcast-auth-endpoint"]');
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const reverbPort = Number(import.meta.env.VITE_REVERB_PORT ?? 8080);
    const reverbScheme = import.meta.env.VITE_REVERB_SCHEME ?? 'http';

    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: reverbKey,
        authEndpoint: authMeta?.getAttribute('content') ?? '/broadcasting/auth',
        csrfToken: csrfMeta?.getAttribute('content') ?? window.App?.csrfToken ?? null,
        wsHost: import.meta.env.VITE_REVERB_HOST ?? window.location.hostname,
        wsPort: reverbPort,
        wssPort: reverbPort,
        forceTLS: reverbScheme === 'https',
        enabledTransports: ['ws', 'wss'],
    });

    window.dispatchEvent(new Event('echo:ready'));
}
