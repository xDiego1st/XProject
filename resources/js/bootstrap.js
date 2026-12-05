/**
 * We'll load the axios HTTP library which allows us to easily issue requests
 * to our Laravel back-end. This library automatically handles sending the
 * CSRF token as a header based on the value of the "XSRF" token cookie.
 */

import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel (Laravel Reverb / Pusher).
 */

import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

const serverBroadcastDriver = document
    .querySelector('meta[name="broadcast-connection"]')
    ?.getAttribute('content')
    ?.trim();

const broadcastDriver = (
    serverBroadcastDriver
    || import.meta.env.VITE_BROADCAST_CONNECTION
    || import.meta.env.VITE_BROADCAST_DRIVER
    || (import.meta.env.VITE_REVERB_APP_KEY ? 'reverb' : (import.meta.env.VITE_PUSHER_APP_KEY ? 'pusher' : 'null'))
).toLowerCase();

if (broadcastDriver === 'reverb' && import.meta.env.VITE_REVERB_APP_KEY) {
    const scheme = (import.meta.env.VITE_REVERB_SCHEME || 'https').toLowerCase();
    const useTls = scheme === 'https';
    const port = Number(import.meta.env.VITE_REVERB_PORT || (useTls ? 443 : 80));

    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: import.meta.env.VITE_REVERB_APP_KEY,
        wsHost: import.meta.env.VITE_REVERB_HOST || window.location.hostname,
        wsPort: port,
        wssPort: port,
        forceTLS: useTls,
        enabledTransports: useTls ? ['ws', 'wss'] : ['ws'],
    });
} else if (broadcastDriver === 'pusher' && import.meta.env.VITE_PUSHER_APP_KEY) {
    const scheme = (import.meta.env.VITE_PUSHER_SCHEME || 'https').toLowerCase();
    const useTls = scheme === 'https';
    const customHost = (import.meta.env.VITE_PUSHER_HOST || '').trim();

    const pusherOptions = {
        broadcaster: 'pusher',
        key: import.meta.env.VITE_PUSHER_APP_KEY,
        cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER || 'mt1',
        forceTLS: useTls,
    };

    if (customHost) {
        const port = Number(import.meta.env.VITE_PUSHER_PORT || (useTls ? 443 : 80));
        pusherOptions.wsHost = customHost;
        pusherOptions.wsPort = port;
        pusherOptions.wssPort = port;
        pusherOptions.enabledTransports = useTls ? ['ws', 'wss'] : ['ws'];
    }

    window.Echo = new Echo(pusherOptions);
} else {
    window.Echo = null;
}
