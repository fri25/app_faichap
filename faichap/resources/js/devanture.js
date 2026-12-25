/*
 * Page restaurant : sa devanture sur la planète, le cuisinier à l'œuvre, et ses plats en manège
 * au-dessus du toit. On fait tourner le manège du doigt ; toucher un plat ouvre sa fiche.
 */
import { Group, Mesh, MeshBasicMaterial, Raycaster, SphereGeometry, Vector2, Vector3 } from 'three';
import { batiment, creerMonde, creerPanneau, creerPlat, cuisiner, decor, Lot, marmite, personnage, R, surPlanete } from './monde.js';

const RAYON = 2.3, HAUTEUR = 4.6;
const modulo = (a, n) => ((a % n) + n) % n;
const borner = (v, max) => Math.max(-max, Math.min(max, v));

export default async function devanture(section) {
    const { nom, variante, toile: rayures, ouvert, plats: menu } = JSON.parse(section.querySelector('[data-menu]').dataset.menu);
    const monde = await creerMonde(section, { recul: 15.5, largeur: 6.7 });
    if (!monde) return null;
    const { toile, planete, piste, nuages, camera, scene, mat, calme, ecoute } = monde;

    /* ---------- Devanture ---------- */
    const lot = new Lot(), vitres = new Lot(), resto = new Group();
    const h = batiment(lot, vitres, variante, rayures, !ouvert);
    resto.add(lot.maillage(mat), creerPanneau(nom, rayures, h));
    if (vitres.formes.length) resto.add(vitres.maillage(monde.matVitres, false));
    resto.applyMatrix4(surPlanete(0, -.25, -.03).scale(new Vector3(1.25, 1.25, 1.25)));
    planete.add(decor(8).maillage(mat), resto);
    // Le décor place une case ou un baobab entre deux arrêts : la devanture reste bien dégagée au centre.
    piste.rotation.z = -.36; // le livreur attend un peu plus loin, tourné vers le restaurant
    monde.livreur.groupe.rotation.y = Math.PI;

    let chef = null, cuisine = null;
    if (ouvert) {
        chef = personnage(mat, { haut: 0xffffff, bas: 0x32406e, coiffe: 'toque' });
        cuisine = marmite(monde);
        chef.groupe.applyMatrix4(surPlanete(.095, -.1, 0, .35));
        cuisine.groupe.applyMatrix4(surPlanete(.165, -.085));
        planete.add(chef.groupe, cuisine.groupe);
    }

    /* ---------- Manège ---------- */
    const N = menu.length, PAS = N ? (Math.PI * 2) / N : 1;
    const zone = new SphereGeometry(1.1, 10, 8), invisible = new MeshBasicMaterial({ visible: false });
    const plats = menu.map((p, i) => {
        const plat = creerPlat(p, monde), cible = new Mesh(zone, invisible);
        cible.userData.i = i;
        plat.add(cible);
        scene.add(plat);
        return { plat, cible, taille: 1 };
    });
    const fiche = section.querySelector('[data-fiche]');
    let phase = 0, vitesse = 0, arret = 0, attente = 4, temps = 0, tire = null, affiche = -1;

    const montrer = () => {
        const i = modulo(Math.round(phase / PAS), N);
        if (i === affiche) return;
        affiche = i;
        const p = menu[i];
        fiche.querySelector('[data-plat]').textContent = p.nom;
        fiche.querySelector('[data-prix]').textContent = p.prix;
        const bouton = fiche.querySelector('[data-ajouter]');
        bouton.disabled = !p.commandable;
        bouton.setAttribute('aria-label', `Ajouter ${p.nom} au panier`);
        if (!calme) fiche.animate([{ transform: 'translateY(8px) scale(.98)' }, { transform: 'none' }], { duration: 240, easing: 'ease-out' });
    };
    const aller = (n) => {
        arret = n;
        attente = 5;
        if (calme) phase = arret * PAS;
        monde.sale = true;
    };

    const avancer = (dt) => {
        temps += dt;
        nuages.rotation.z = temps * .02;
        monde.conduire(dt, temps, 0, -1, 0);
        monde.animerPlats(dt);
        if (chef) cuisiner(chef, cuisine, temps, dt, { cuit: true });
        if (!N) return;
        if (!tire) {
            const reste = arret * PAS - phase;
            vitesse += (borner(reste * 3, 2.4) - vitesse) * Math.min(1, dt * 5);
            phase += vitesse * dt;
            if (Math.abs(reste) < .04 && !monde.enVol() && N > 1 && (attente -= dt) <= 0) { arret++; attente = 3.2; }
        }
        montrer();
        plats.forEach((p, i) => {
            const a = i * PAS - phase, devant = Math.cos(a); // 1 : devant, -1 : derrière
            const voulue = .56 + (devant + 1) * .2 + (i === affiche ? .06 : 0);
            p.taille += (voulue - p.taille) * Math.min(1, dt * 7 || 1);
            p.plat.position.set(Math.sin(a) * RAYON, R + HAUTEUR - devant * .3 + Math.sin(temps * 1.6 + i) * .06, devant * RAYON - .6);
            p.plat.scale.setScalar(p.taille);
            p.plat.rotation.set(-.12, Math.sin(a) * .3 + Math.sin(temps * .8 + i) * .12, 0);
        });
    };

    /* ---------- Gestes ---------- */
    // La fiche du plat est celle du menu, plus bas dans la page.
    const ouvrir = () => document.getElementById(`plat-${menu[affiche].id}`)?.click();
    toile.addEventListener('pointerdown', (e) => { tire = { x: e.clientX, x0: e.clientX, y0: e.clientY, t: performance.now() }; toile.setPointerCapture(e.pointerId); }, ecoute);
    toile.addEventListener('pointermove', (e) => {
        monde.souris = e.pointerType === 'mouse' ? (e.clientX / monde.largeur - .5) * .6 : 0;
        if (!tire || !N) return;
        const maintenant = performance.now(), delta = (-(e.clientX - tire.x) * monde.parPixel() * R) / RAYON;
        phase += delta;
        vitesse = vitesse * .6 + (delta / Math.max(.008, (maintenant - tire.t) / 1000)) * .4;
        tire.x = e.clientX; tire.t = maintenant;
        monde.sale = true;
    }, ecoute);
    const lacher = (e) => {
        if (!tire || !N) { tire = null; return; }
        const clic = e.type === 'pointerup' && Math.hypot(e.clientX - tire.x0, e.clientY - tire.y0) < 7;
        tire = null;
        if (!clic) { aller(Math.round((phase + borner(vitesse, 5) * .25) / PAS)); return; }
        const r = toile.getBoundingClientRect(), rayon = new Raycaster();
        rayon.setFromCamera(new Vector2(((e.clientX - r.left) / r.width) * 2 - 1, 1 - ((e.clientY - r.top) / r.height) * 2), camera);
        const touche = rayon.intersectObjects(plats.map((p) => p.cible))[0]?.object.userData.i;
        if (touche === undefined) return;
        const ecart = modulo(touche - arret + Math.floor(N / 2), N) - Math.floor(N / 2);
        if (ecart === 0) ouvrir(); else aller(arret + ecart);
    };
    toile.addEventListener('pointerup', lacher, ecoute);
    toile.addEventListener('pointercancel', lacher, ecoute);

    if (N) {
        section.querySelector('[data-precedent]').addEventListener('click', () => aller(arret - 1), ecoute);
        section.querySelector('[data-suivant]').addEventListener('click', () => aller(arret + 1), ecoute);
        section.querySelector('[data-ouvrir]').addEventListener('click', ouvrir, ecoute);
        // Le plat choisi s'envole vers le panier de l'en-tête.
        const panier = () => {
            const b = document.querySelector('[data-panier]').getBoundingClientRect(), r = toile.getBoundingClientRect();
            const v = new Vector3(((b.left + b.width / 2 - r.left) / r.width) * 2 - 1, 1 - ((b.top + b.height / 2 - r.top) / r.height) * 2, .5).unproject(camera);
            return camera.position.clone().add(v.sub(camera.position).normalize().multiplyScalar(9));
        };
        section.querySelector('[data-ajouter]').addEventListener('click', () => {
            const p = plats[affiche];
            window.Livewire.find(section.closest('[wire\\:id]').getAttribute('wire:id')).addToCart(menu[affiche].id);
            attente = 3;
            if (calme || monde.enVol()) return;
            const copie = p.plat.clone();
            copie.remove(copie.children.at(-1)); // sans la zone de toucher
            monde.lancerPlat(copie, p.plat.position.clone(), panier, { echelles: [p.taille, .12], caisse: false, ouvre: false });
            p.taille = .05; // un nouveau plat prend sa place
        }, ecoute);
    }
    const pause = section.querySelector('[data-pause]');
    const majPause = () => { section.classList.toggle('en-pause', monde.fige); pause.setAttribute('aria-label', monde.fige ? 'Reprendre l’animation' : 'Mettre l’animation en pause'); };
    pause.hidden = calme;
    pause.addEventListener('click', () => { monde.fige = !monde.fige; majPause(); }, ecoute);
    majPause();

    monde.lancer(avancer);
    monde.livreur.phare.visible = false; // moto à l'arrêt
    return monde.arreter;
}
