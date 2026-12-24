// Enregistrement du service worker (PWA : installation sur téléphone, page hors ligne).
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}

/*
 * Partage d'une carte 9:16 (section 4.5) :
 * 1. API Web Share avec le fichier image (WhatsApp Statut, Instagram, Facebook Stories) ;
 * 2. sinon partage du lien seul ;
 * 3. sinon téléchargement de l'image.
 */
window.FaiChapShare = async ({ image, url, text, filename }) => {
    try {
        const blob = await (await fetch(image, { credentials: 'same-origin' })).blob();
        const file = new File([blob], filename, { type: 'image/jpeg' });

        if (navigator.canShare?.({ files: [file] })) {
            await navigator.share({ files: [file], text: `${text} ${url}` });
            return;
        }
        if (navigator.share) {
            await navigator.share({ title: 'FaiChap', text, url });
            return;
        }
    } catch (error) {
        if (error?.name === 'AbortError') return; // partage annulé par l'utilisateur
    }

    const link = document.createElement('a');
    link.href = `${image}?telecharger=1`;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    link.remove();
};
