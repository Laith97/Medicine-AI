import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

/**
 * LARAVEL ECHO - Standard configuration
 */

import Pusher from 'pusher-js';
import Echo from 'laravel-echo';

window.Pusher = Pusher;

// Get Pusher credentials: prefer the key the server signs auth with (meta tag),
// falling back to the build-time env var. Never hardcode a shared fallback key.
const pusherKey =
    document.querySelector('meta[name="pusher-key"]')?.getAttribute('content') ||
    (typeof import.meta !== 'undefined' && import.meta.env ? import.meta.env.VITE_PUSHER_APP_KEY : '');
const pusherCluster =
    document.querySelector('meta[name="pusher-cluster"]')?.getAttribute('content') ||
    (typeof import.meta !== 'undefined' && import.meta.env ? import.meta.env.VITE_PUSHER_APP_CLUSTER : '') ||
    'mt1';

if (pusherKey) {
    window.Echo = new Echo({
        broadcaster: 'pusher',
        key: pusherKey,
        cluster: pusherCluster,
        forceTLS: true,
        authEndpoint: '/broadcasting/auth',
        auth: {
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'),
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        },
    });

    console.log('Laravel Echo initialized with Pusher');
} else {
    window.Echo = null;
    console.warn('Pusher app key not configured; real-time Echo disabled');
}
