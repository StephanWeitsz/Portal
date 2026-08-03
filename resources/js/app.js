import { registerSW } from 'virtual:pwa-register';

const updateServiceWorker = registerSW({
    immediate: true,
    onNeedRefresh() {
        updateServiceWorker(true);
    },
});

window.vrpPwa = {
    async requestPushPermission() {
        if (!('Notification' in window) || !('serviceWorker' in navigator)) {
            return 'unsupported';
        }

        return Notification.requestPermission();
    },

    async getPushSubscription(options = {}) {
        if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
            return null;
        }

        const registration = await navigator.serviceWorker.ready;
        const existing = await registration.pushManager.getSubscription();

        if (existing || !options.applicationServerKey) {
            return existing;
        }

        return registration.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: options.applicationServerKey,
        });
    },
};
