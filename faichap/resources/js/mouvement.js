/* Mouvements de l'espace client : scènes 3D, inclinaison des cartes, vol du plat vers le panier. */
const calme = matchMedia('(prefers-reduced-motion: reduce)');
// La 3D n'est téléchargée que sur les pages qui ont une scène.
const SCENES = [
    ['[data-tournee]', () => import('./tournee.js')],
    ['[data-devanture]', () => import('./devanture.js')],
    ['[data-suivi]', () => import('./suivi.js')],
];
let arreter = null, passage = 0;

async function demarrer() {
    arreter?.();
    arreter = null;
    const essai = ++passage;
    const [selecteur, charger] = SCENES.find(([s]) => document.querySelector(s)) ?? [];
    if (!charger) return;
    const { default: lancer } = await charger();
    const section = document.querySelector(selecteur);
    if (essai !== passage || !section) return; // page quittée entre-temps
    const fin = await lancer(section);
    if (essai === passage) arreter = fin;
    else fin?.();
}
document.addEventListener('livewire:navigated', demarrer); // se déclenche aussi au premier chargement

// Souris : les éléments [data-incline] suivent le pointeur en 3D.
if (matchMedia('(hover: hover) and (pointer: fine)').matches) {
    let carte = null;
    const poser = (el, x, y) => { el.style.setProperty('--ix', x); el.style.setProperty('--iy', y); };
    document.addEventListener('pointermove', (e) => {
        if (calme.matches) return;
        const cible = e.target.closest?.('[data-incline]') ?? null;
        if (carte && carte !== cible) poser(carte, 0, 0);
        carte = cible;
        if (!cible) return;
        const r = cible.getBoundingClientRect();
        poser(cible, ((e.clientX - r.left) / r.width - .5).toFixed(3), ((e.clientY - r.top) / r.height - .5).toFixed(3));
    }, { passive: true });
}

// Ajout au panier : la photo du plat s'envole vers le panier.
document.addEventListener('click', (e) => {
    const bouton = e.target.closest?.('.btn-ajout');
    if (!bouton || calme.matches) return;
    const source = bouton.closest('article')?.querySelector('[data-visuel]');
    const panier = document.querySelector('.cart-bar') ?? document.querySelector('[data-panier]');
    if (!source || !panier) return;

    const a = source.getBoundingClientRect(), b = panier.getBoundingClientRect();
    const cote = Math.min(a.width, a.height, 110);
    const copie = source.cloneNode(true);
    copie.removeAttribute('data-visuel');
    copie.setAttribute('aria-hidden', 'true');
    copie.className = 'plat-volant';
    copie.querySelectorAll('img').forEach((img) => { img.loading = 'eager'; img.decoding = 'sync'; });
    Object.assign(copie.style, { width: `${cote}px`, height: `${cote}px`, left: `${a.left + (a.width - cote) / 2}px`, top: `${a.top + (a.height - cote) / 2}px` });
    document.body.appendChild(copie);

    const dx = b.left + 28 - (a.left + a.width / 2), dy = b.top + b.height / 2 - (a.top + a.height / 2);
    copie.animate([
        { transform: 'perspective(600px) translate(0, 0) rotateY(0) scale(1)' },
        { transform: `perspective(600px) translate(${dx * .4}px, ${Math.min(dy * .3, 0) - 90}px) rotateY(200deg) scale(1.05)`, offset: .45, easing: 'ease-in' },
        { transform: `perspective(600px) translate(${dx}px, ${dy}px) rotateY(360deg) scale(.18)`, opacity: .7 },
    ], { duration: 750, easing: 'ease-out' }).finished.finally(() => copie.remove());
}, true);
