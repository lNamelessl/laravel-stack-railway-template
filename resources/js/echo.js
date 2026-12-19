import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

// The Reverb key and public host differ per deployment, so they cannot be
// compiled into this file. The Blade layout writes them to window.LaravelReverb
// at run time (resources/views/partials/head.blade.php).
const config = window.LaravelReverb;

if (config && config.key && config.host) {
    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: config.key,
        wsHost: config.host,
        wsPort: config.port,
        wssPort: config.port,
        forceTLS: config.scheme !== 'http',
        enabledTransports: ['ws', 'wss'],
    });

    // Re-send the Reverb events as Livewire events. Livewire may not have
    // started yet when this module runs, so wait for its init event if needed.
    const forward = (name) => (payload) => {
        const send = () => window.Livewire?.dispatch(name, payload);

        if (window.Livewire) {
            send();
        } else {
            window.addEventListener('livewire:init', send, { once: true });
        }
    };

    window.Echo.channel('demo-runs')
        .listen('.App\\Events\\DemoRunRecorded', forward('demo-run-recorded'))
        .listen('.App\\Events\\DemoScheduled', forward('demo-scheduled'));
}
