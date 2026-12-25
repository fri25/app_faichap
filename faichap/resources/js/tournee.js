/*
 * « La tournée » (accueil) : une petite planète Natitingou que l'on fait tourner.
 * Le livreur roule de restaurant en restaurant ; chaque arrêt est un vrai partenaire et un vrai plat.
 */
import { BoxGeometry, Group, Mesh, MeshBasicMaterial, Raycaster, Vector2, Vector3 } from 'three';
import { batiment, CIELS, creerMonde, creerPanneau, creerPlat, decor, Lot, surPlanete } from './monde.js';

const modulo = (a, n) => ((a % n) + n) % n;

export default async function tournee(section) {
    const etapes = JSON.parse(section.querySelector('[data-etapes]').dataset.etapes);
    if (etapes.length === 0) return null; // image fixe
    const monde = await creerMonde(section);
    if (!monde) return null;
    const { toile, planete, nuages, camera, calme, ecoute } = monde;

    // Le tour complet compte au moins 6 emplacements : les partenaires se répètent s'ils sont peu nombreux.
    const places = [...etapes.keys()];
    while (places.length < 6) places.push(places.length % etapes.length);
    const N = places.length, PAS = (Math.PI * 2) / N;

    const lot = decor(N), vitres = new Lot(), cibles = [], plats = [];
    places.forEach((iEtape, i) => {
        const e = etapes[iEtape], repere = surPlanete(i * PAS, -.25, -.03).scale(new Vector3(1.25, 1.25, 1.25));
        lot.base = vitres.base = repere;
        const h = batiment(lot, vitres, e.variante, e.toile), arret = new Group(), plat = creerPlat(e, monde);
        arret.applyMatrix4(repere);
        plat.position.set(0, h + 1.92, .2);
        const zone = new Mesh(new BoxGeometry(3, 5, 2), new MeshBasicMaterial({ visible: false }));
        zone.position.y = 2.2;
        zone.userData.place = i;
        arret.add(creerPanneau(e.nom, e.toile, h), plat, zone);
        cibles.push(zone);
        plats.push({ plat, y: h + 1.92 });
        planete.add(arret);
    });
    planete.add(lot.maillage(monde.mat), vitres.maillage(monde.matVitres, false));

    /* ---------- Conduite ---------- */
    let phase = 0, vitesse = 0, arret = 0, attente = 1.6, sens = 1, tire = null, enPause = calme, affiche = -1, temps = 0;
    const fiche = section.querySelector('[data-fiche]');

    const montrer = () => {
        const place = modulo(Math.round(phase / PAS), N);
        if (affiche === place) return;
        affiche = place;
        const e = etapes[places[place]];
        fiche.querySelector('[data-nom]').textContent = e.nom;
        fiche.querySelector('[data-type]').textContent = e.type;
        fiche.querySelector('[data-toile]').style.setProperty('--toile', e.toile);
        fiche.querySelector('[data-plat]').textContent = e.plat;
        fiche.querySelector('[data-prix]').textContent = e.prix;
        fiche.querySelector('[data-lien]').href = e.url;
        const bouton = fiche.querySelector('[data-ajouter]');
        bouton.disabled = !e.commandable;
        bouton.setAttribute('aria-label', `Ajouter ${e.plat} au panier`);
        fiche.querySelector('[data-ferme]').hidden = e.commandable;
        if (!calme) fiche.animate([{ transform: 'translateY(10px) scale(.97)' }, { transform: 'none' }], { duration: 260, easing: 'ease-out' });
    };
    const aller = (place) => {
        arret = place;
        attente = 5;
        if (calme) { phase = arret * PAS; montrer(); }
        monde.sale = true;
    };

    const avancer = (dt) => {
        temps += dt;
        if (!tire) {
            const reste = arret * PAS - phase;
            vitesse += (Math.max(-1.15, Math.min(1.15, reste * 2.1)) - vitesse) * Math.min(1, dt * 3.2);
            phase += vitesse * dt;
            if (Math.abs(reste) < .03) {
                attente -= dt;
                if (attente <= 0 && !enPause && !monde.enVol()) { arret++; attente = 3.4; }
            }
        }
        // Sens de marche : celui du doigt, sinon celui du prochain arrêt.
        const vers = tire ? vitesse : arret * PAS - phase;
        if (Math.abs(vers) > .2) sens = Math.sign(vers);
        planete.rotation.z = phase;
        nuages.rotation.z = phase * .55 + temps * .012;
        montrer();

        const cabre = Math.max(-.07, Math.min(.2, (Math.abs(arret * PAS - phase) * 2.1 - Math.abs(vitesse)) * .1));
        monde.conduire(dt, temps, vitesse, sens, tire ? 0 : cabre);
        monde.animerPlats(dt);

        plats.forEach(({ plat, y }, i) => {
            const devant = i === modulo(Math.round(phase / PAS), N);
            plat.scale.setScalar(plat.scale.x + ((devant ? 1.16 : .85) - plat.scale.x) * Math.min(1, dt * 5));
            plat.position.y = y + Math.sin(temps * 1.7 + i) * .1;
            // Face au client à l'arrêt, sinon tourne comme une pièce.
            plat.rotation.y += devant ? (Math.round(plat.rotation.y / Math.PI) * Math.PI + Math.sin(temps) * .3 - plat.rotation.y) * Math.min(1, dt * 6) : dt * 1.5;
        });
    };

    /* ---------- Gestes ---------- */
    toile.addEventListener('pointerdown', (e) => { tire = { x: e.clientX, x0: e.clientX, y0: e.clientY, t: performance.now() }; toile.setPointerCapture(e.pointerId); }, ecoute);
    toile.addEventListener('pointermove', (e) => {
        monde.souris = e.pointerType === 'mouse' ? e.clientX / monde.largeur - .5 : 0;
        if (!tire) return;
        const maintenant = performance.now(), delta = -(e.clientX - tire.x) * monde.parPixel();
        phase += delta;
        vitesse = vitesse * .6 + (delta / Math.max(.008, (maintenant - tire.t) / 1000)) * .4;
        tire.x = e.clientX; tire.t = maintenant;
        monde.sale = true;
    }, ecoute);
    const lacher = (e) => {
        if (!tire) return;
        const clic = e.type === 'pointerup' && Math.hypot(e.clientX - tire.x0, e.clientY - tire.y0) < 7;
        tire = null;
        if (clic) {
            const r = toile.getBoundingClientRect(), rayon = new Raycaster();
            rayon.setFromCamera(new Vector2(((e.clientX - r.left) / r.width) * 2 - 1, 1 - ((e.clientY - r.top) / r.height) * 2), camera);
            const touche = rayon.intersectObjects(cibles)[0]?.object.userData.place;
            if (touche === undefined) return;
            const ecart = modulo(touche - arret + Math.floor(N / 2), N) - Math.floor(N / 2);
            if (ecart === 0) section.querySelector('[data-lien]').click();
            else aller(arret + ecart);
            return;
        }
        aller(Math.round((phase + Math.max(-3, Math.min(3, vitesse)) * .45) / PAS));
    };
    toile.addEventListener('pointerup', lacher, ecoute);
    toile.addEventListener('pointercancel', lacher, ecoute);
    section.querySelector('[data-precedent]').addEventListener('click', () => aller(arret - 1), ecoute);
    section.querySelector('[data-suivant]').addEventListener('click', () => aller(arret + 1), ecoute);
    const heures = Object.keys(CIELS);
    section.querySelector('[data-heure-suivante]').addEventListener('click', () => monde.eclairer(heures[(heures.indexOf(monde.heure) + 1) % heures.length]), ecoute);
    const pause = section.querySelector('[data-pause]');
    const majPause = () => { section.classList.toggle('en-pause', enPause); pause.setAttribute('aria-label', enPause ? 'Reprendre la tournée' : 'Mettre la tournée en pause'); };
    pause.addEventListener('click', () => { enPause = !enPause; attente = 0; majPause(); }, ecoute);
    majPause();

    section.querySelector('[data-ajouter]').addEventListener('click', () => {
        const { plat } = plats[affiche];
        window.Livewire.find(section.closest('[wire\\:id]').getAttribute('wire:id')).addToCart(etapes[places[affiche]].id);
        attente = 3;
        if (calme || monde.enVol()) return;
        monde.lancerPlat(plat.clone(), plat.getWorldPosition(new Vector3()), monde.caisse);
        plat.scale.setScalar(.05); // un nouveau plat « repousse » au-dessus du restaurant
    }, ecoute);

    monde.lancer(avancer);
    return monde.arreter;
}
