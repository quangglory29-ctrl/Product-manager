import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

if (import.meta.env.DEV) {
    Pusher.logToConsole = true;
}

export function createEcho() {
    const token = localStorage.getItem('auth_token');

    const echo = new Echo({
        broadcaster: 'pusher',
        key: import.meta.env.VITE_PUSHER_APP_KEY || 'local',
        wsHost: import.meta.env.VITE_PUSHER_HOST || window.location.hostname,
        wsPort: Number(import.meta.env.VITE_PUSHER_PORT || 6001),
        wssPort: Number(import.meta.env.VITE_PUSHER_PORT || 6001),
        forceTLS: (import.meta.env.VITE_PUSHER_SCHEME || 'http') === 'https',
        enabledTransports: ['ws', 'wss'],
        cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER || 'mt1',
        authEndpoint: '/broadcasting/auth',
        auth: {
            headers: {
                Authorization: `Bearer ${token}`,
            },
        },
    });

    if (import.meta.env.DEV) {
        echo.connector.pusher.connection.bind('connected', () => {
            console.info('[Echo] connected');
        });

        echo.connector.pusher.connection.bind('error', (error) => {
            console.error('[Echo] connection error', error);
        });
    }

    return echo;
}
