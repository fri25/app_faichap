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
    if (!bouton || calme.matches || glisse) return;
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

/*
 * Listes sans barre de défilement, à faire glisser, avec un petit élan au lâcher :
 * - [data-defile] (catégories de l'accueil) défile seule : l'animation est en CSS, on déplace seulement son temps ;
 * - .sans-barre et .carrousel : le doigt les fait déjà défiler, seule la souris a besoin d'aide.
 */
let geste = null, glisse = false, lien = null;
const bande = (el, souris = false) => {
    const zone = el.closest?.('[data-defile], .carrousel, .sans-barre');
    if (zone && !zone.matches('[data-defile]')) {
        const max = zone.scrollWidth - zone.clientWidth;
        let x = zone.scrollLeft;
        return souris && max > 1 ? { zone, avancer: (px) => { x = Math.min(max, Math.max(0, x + px)); zone.scrollLeft = x; } } : null;
    }
    const piste = zone?.firstElementChild, anim = piste?.getAnimations()[0];
    if (!anim) return null; // animations réduites : tout est affiché, rien à faire glisser
    const duree = anim.effect.getComputedTiming().duration, pas = piste.offsetWidth / piste.children.length;
    return { zone, avancer: (px) => { anim.currentTime = (((anim.currentTime + (px / pas) * duree) % duree) + duree) % duree; } };
};
document.addEventListener('pointerdown', (e) => {
    glisse = false;
    const b = e.button === 0 && bande(e.target, e.pointerType === 'mouse');
    if (!b) return;
    clearTimeout(b.zone.reprise);
    b.zone.classList.add('defile-tenu');
    geste = { ...b, id: e.pointerId, debut: e.clientX, x: e.clientX, t: e.timeStamp, v: 0 };
});
document.addEventListener('pointermove', (e) => {
    if (geste?.id !== e.pointerId) return;
    if (e.pointerType === 'mouse' && !e.buttons) return lacher(e); // bouton relâché hors de la fenêtre
    if (!glisse && Math.abs(e.clientX - geste.debut) < 6) return; // simple appui : c'est un clic
    glisse = true;
    geste.zone.classList.add('en-glisse');
    const dx = geste.x - e.clientX;
    geste.avancer(dx);
    geste.v = geste.v * .6 + (dx / Math.max(1, e.timeStamp - geste.t)) * .4;
    Object.assign(geste, { x: e.clientX, t: e.timeStamp });
}, { passive: true });
const lacher = (e) => {
    if (geste?.id !== e.pointerId) return;
    const { zone, avancer, t } = geste, pause = glisse ? 900 : 0;
    let v = e.timeStamp - t < 80 ? geste.v : 0, avant = performance.now();
    geste = null;
    zone.classList.remove('en-glisse');
    setTimeout(() => { glisse = false; }, 60); // après le clic qui suit le lâcher
    const elan = (la) => {
        if (geste?.zone === zone) return;
        avancer(v * Math.min(40, la - avant));
        avant = la;
        v *= .94;
        if (Math.abs(v) > .03) requestAnimationFrame(elan);
        else zone.reprise = setTimeout(() => zone.classList.remove('defile-tenu'), pause);
    };
    requestAnimationFrame(elan);
};
document.addEventListener('pointerup', lacher);
document.addEventListener('pointercancel', lacher);
document.addEventListener('dragstart', (e) => { if (geste) e.preventDefault(); }); // pas de copie fantôme du lien ou de l'image
// Livewire ouvre un lien dès le relâchement de la souris, donc aussi à la fin d'un glissement : on attend le vrai clic.
document.addEventListener('mousedown', (e) => {
    lien = null;
    if (!geste || e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
    lien = e.target.closest('a[wire\\:navigate]');
    if (lien) e.stopPropagation();
}, true);
document.addEventListener('click', (e) => {
    const ouvrir = lien?.contains(e.target) ? lien : null;
    lien = null;
    if (!glisse && !ouvrir) return;
    if (glisse && !e.target.closest?.('[data-defile], .carrousel, .sans-barre')) return;
    e.preventDefault();
    e.stopPropagation();
    if (!glisse) window.Livewire.navigate(ouvrir.href);
}, true);
// Au centre : la catégorie atteinte avec la touche Tab, ou celle déjà choisie à l'ouverture de la page.
const centrer = (el) => {
    const b = el && bande(el);
    if (!b) return;
    b.zone.scrollLeft = 0;
    const r = el.getBoundingClientRect(), z = b.zone.getBoundingClientRect();
    b.avancer(r.left + r.width / 2 - z.left - z.width / 2);
};
document.addEventListener('focusin', (e) => { if (e.target.matches?.(':focus-visible')) centrer(e.target); });
document.addEventListener('livewire:navigated', () => centrer(document.querySelector('[data-defile] [aria-pressed="true"]')));
