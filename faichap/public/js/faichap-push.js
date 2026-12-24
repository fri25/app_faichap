/*
 * FaiChap — notifications push (Web Push VAPID) et alerte sonore.
 * Utilisé par l'espace livreur et l'espace partenaire.
 *   FaiChap.enablePush()  : demande l'autorisation et enregistre l'abonnement du téléphone
 *   FaiChap.unlockSound() : à appeler après un clic (les navigateurs bloquent le son sinon)
 *   FaiChap.beep()        : alerte sonore (3 bips) + vibration
 */
(function () {
    const meta = (name) => document.querySelector(`meta[name="${name}"]`)?.content;

    function urlBase64ToUint8Array(base64) {
        const padding = '='.repeat((4 - (base64.length % 4)) % 4);
        const raw = atob((base64 + padding).replace(/-/g, '+').replace(/_/g, '/'));
        return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)));
    }

    let audio = null;

    window.FaiChap = {
        pushSupported() {
            return 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
        },

        /** unsupported | default | granted | denied */
        pushState() {
            return this.pushSupported() ? Notification.permission : 'unsupported';
        },

        async enablePush() {
            if (!this.pushSupported()) {
                throw new Error('Notifications non prises en charge : sur iPhone (iOS 16.4+), ajoutez d’abord FaiChap à l’écran d’accueil.');
            }
            const permission = await Notification.requestPermission();
            if (permission !== 'granted') throw new Error('Notifications refusées dans le navigateur.');

            const registration = await navigator.serviceWorker.register('/sw.js');
            await navigator.serviceWorker.ready;
            const subscription = await registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: urlBase64ToUint8Array(meta('vapid-key')),
            });

            const json = subscription.toJSON();
            const encoding = (PushManager.supportedContentEncodings || ['aes128gcm'])[0];
            const response = await fetch('/push/abonnement', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': meta('csrf-token') },
                body: JSON.stringify({ endpoint: json.endpoint, keys: json.keys, contentEncoding: encoding }),
                credentials: 'same-origin',
            });
            if (!response.ok) throw new Error('Abonnement non enregistré.');
            return true;
        },

        unlockSound() {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!audio && Ctx) audio = new Ctx();
            audio?.resume();
        },

        beep() {
            navigator.vibrate?.([300, 100, 300]);
            if (!audio) return;
            [0, 0.35, 0.7].forEach((offset) => {
                const osc = audio.createOscillator();
                const gain = audio.createGain();
                osc.type = 'sine';
                osc.frequency.value = 880;
                gain.gain.setValueAtTime(0.0001, audio.currentTime + offset);
                gain.gain.exponentialRampToValueAtTime(0.4, audio.currentTime + offset + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.0001, audio.currentTime + offset + 0.25);
                osc.connect(gain).connect(audio.destination);
                osc.start(audio.currentTime + offset);
                osc.stop(audio.currentTime + offset + 0.3);
            });
        },
    };
})();
