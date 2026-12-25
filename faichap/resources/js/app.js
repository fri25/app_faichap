import './mouvement.js';
import './partage.js';

// Enregistrement du service worker (PWA : installation sur téléphone, page hors ligne).
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
