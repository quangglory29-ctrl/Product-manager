import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

if (import.meta.env.DEV) {
    Pusher.logToConsole = true;
}

export function createEcho() {
    const token = localStorage.getItem('auth_token');

    const echo = new Echo({
        broadcaster: 'reverb',
        key: import.meta.env.VITE_REVERB_APP_KEY,
        wsHost: import.meta.env.VITE_REVERB_HOST,
        wsPort: import.meta.env.VITE_REVERB_PORT ?? 8080,
        wssPort: import.meta.env.VITE_REVERB_PORT ?? 8080,
        forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
        enabledTransports: ['ws', 'wss'],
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
