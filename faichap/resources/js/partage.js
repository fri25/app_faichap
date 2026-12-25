/*
 * Partage d'un plat (section 4.5) : la carte 9:16 et le lien du plat, dans le même message.
 * Utilisé par la page du plat et par la fenêtre « Partager » des espaces partenaire et admin.
 * - Android : la carte est jointe et le lien, cliquable, lui sert de légende.
 * - iPhone et ordinateur : l'image et le texte ne partent pas ensemble de façon fiable. Le bouton ouvre
 *   WhatsApp avec le lien, dont l'aperçu affiche la carte horizontale (balises Open Graph).
 */
const imageAvecTexte = () => /Android/i.test(navigator.userAgent) && typeof navigator.canShare === 'function';

window.partagePlat = ({ carte, nom, message, lien }) => ({
    fichier: null,
    copie: false,
    copiable: Boolean(navigator.clipboard),

    init() {
        const image = this.$refs.carte;
        if (image.complete && image.naturalWidth) this.preparer();
    },

    // La carte est prête avant le clic : un téléchargement pendant le clic ferait refuser le partage.
    async preparer() {
        if (this.fichier || !imageAvecTexte()) return;
        try {
            const reponse = await fetch(carte, { credentials: 'same-origin' });
            if (!reponse.ok) return;
            const fichier = new File([await reponse.blob()], nom, { type: 'image/jpeg' });
            if (navigator.canShare({ files: [fichier], text: message })) this.fichier = fichier;
        } catch { /* le lien WhatsApp du bouton prend le relais */ }
    },

    async partager(evenement) {
        if (!this.fichier) return; // suit le lien WhatsApp
        evenement.preventDefault();
        const secours = evenement.currentTarget.href;
        try {
            await navigator.share({ files: [this.fichier], text: message });
        } catch (erreur) {
            if (erreur?.name !== 'AbortError') window.location.href = secours; // AbortError : partage annulé
        }
    },

    async copier() {
        try {
            await navigator.clipboard.writeText(lien);
            this.copie = true;
            setTimeout(() => { this.copie = false; }, 2500);
        } catch {
            const text = 'Copie impossible : appuyez longuement sur le lien';
            // Espaces partenaire et admin : notification Filament ; site : bandeau du bas.
            if (window.FilamentNotification) new window.FilamentNotification().title(text).danger().send();
            else this.$dispatch('toast', { text });
        }
    },
});
