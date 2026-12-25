/*
 * Suivi de commande sur la planète : les cuisines s'activent, le livreur passe de restaurant en
 * restaurant, prend la route, puis arrive chez le client. La scène suit uniquement les étapes
 * enregistrées (attribut data-scene, mis à jour par Livewire) : ce n'est pas une position GPS.
 */
import { Color, ConeGeometry, DoubleSide, Group, InstancedMesh, Mesh, MeshBasicMaterial, Object3D, PlaneGeometry, Sprite, SpriteMaterial, Vector3 } from 'three';
import { batiment, bulle, creerMonde, creerPanneau, creerPlat, cuisiner, decor, G, Lot, marmite, personnage, R, surPlanete } from './monde.js';

const ECART = .11; // la moto s'arrête juste avant le bâtiment, pour ne pas le cacher
const HORIZON = 1.6;
const borner = (v, max) => Math.max(-max, Math.min(max, v));
const vers = (a, b, k) => a + (b - a) * Math.min(1, k);

/* ---------- Constructions ---------- */

function garage(lot) {
    lot.ajouter(G.boite, 0x2a2ac8, [0, .85, 0], undefined, [2.8, 1.7, 1.5]);
    lot.ajouter(G.boite, 0xfec200, [0, 1.74, 0], undefined, [2.96, .14, 1.66]);
    lot.ajouter(G.boite, 0x14142b, [0, .6, .755], undefined, [1.9, 1.2, .04]);
    for (const x of [-1.05, 1.05]) lot.ajouter(G.boite, 0xffffff, [x, .62, .78], undefined, [.12, 1.26, .08]);
    lot.ajouter(G.boite, 0xffffff, [0, 1.27, .78], undefined, [2.22, .12, .08]);
    return 1.7;
}

export function maison(lot, vitres) {
    lot.ajouter(G.boite, 0xfff3dc, [0, .75, 0], undefined, [2.3, 1.5, 1.5]);
    lot.ajouter(new ConeGeometry(1.95, 1.05, 4), 0xc3161c, [0, 2, 0], [0, Math.PI / 4, 0], [1, 1, .8]);
    lot.ajouter(G.boite, 0x2121a3, [-.45, .55, .76], undefined, [.56, 1.1, .06]).ajouter(G.boule, 0xfec200, [-.28, .55, .81], undefined, [.045, .045, .045]);
    lot.ajouter(G.boite, 0xd9c3a0, [-.45, .04, 1], undefined, [.8, .08, .5]);
    lot.ajouter(G.boite, 0x2121a3, [.55, .85, .755], undefined, [.76, .66, .05]);
    vitres.ajouter(G.boite, 0xffffff, [.55, .85, .775], undefined, [.62, .52, .05]);
    lot.ajouter(G.boite, 0x2121a3, [.55, .85, .8], undefined, [.05, .54, .05]);
    for (const x of [.3, .55, .8]) lot.ajouter(G.caillou, [0xfec200, 0xe0242b, 0xffffff][Math.round((x - .3) * 4)], [x, .48, .86], undefined, [.11, .1, .1]);
}

/** Confettis aux couleurs de FaiChap. */
function confettis(monde) {
    const n = 90, repere = new Object3D(), couleurs = [0xfec200, 0xe0242b, 0xffffff, 0x3f6fe0, 0x35b56a].map((c) => new Color(c));
    const mailles = new InstancedMesh(new PlaneGeometry(.17, .11), new MeshBasicMaterial({ side: DoubleSide }), n);
    const morceaux = Array.from({ length: n }, (_, i) => { mailles.setColorAt(i, couleurs[i % 5]); return { p: new Vector3(), v: new Vector3(), r: 0 }; });
    mailles.visible = false;
    mailles.frustumCulled = false;
    monde.scene.add(mailles);
    let vie = 0;
    return {
        lancer() {
            vie = 5;
            mailles.visible = true;
            for (const m of morceaux) {
                m.p.set((Math.random() - .5) * 1.6, R + 1.4, .8);
                m.v.set((Math.random() - .5) * 6.5, 5 + Math.random() * 5.5, (Math.random() - .3) * 3);
                m.r = Math.random() * 6;
            }
        },
        animer(dt) {
            if (vie <= 0) return;
            vie -= dt;
            mailles.visible = vie > 0;
            morceaux.forEach((m, i) => {
                m.v.y = Math.max(-1.7, m.v.y - 9 * dt);
                m.v.x *= 1 - dt * .9;
                m.p.addScaledVector(m.v, dt);
                m.r += dt * 6;
                repere.position.copy(m.p);
                repere.rotation.set(m.r, m.r * .7, i);
                repere.scale.setScalar(Math.min(1, vie));
                repere.updateMatrix();
                mailles.setMatrixAt(i, repere.matrix);
            });
            mailles.instanceMatrix.needsUpdate = true;
        },
    };
}

/* ---------- Scène ---------- */

export default async function suivi(section) {
    const source = section.querySelector('[data-scene]');
    let etat = JSON.parse(source.dataset.scene);
    const monde = await creerMonde(section);
    if (!monde) return null;
    const { toile, planete, piste, nuages, calme, ecoute, mat } = monde;
    const nb = etat.arrets.length, N = Math.max(8, nb + 3), PAS = (Math.PI * 2) / N;

    planete.add(decor(N).maillage(mat));

    /** Bâtiment posé à un emplacement ; « construire » renvoie sa hauteur. */
    const poser = (angle, texte, couleur, construire, hauteurPanneau) => {
        const lot = new Lot(), vitres = new Lot(), groupe = new Group();
        const h = construire(lot, vitres) ?? hauteurPanneau;
        groupe.add(lot.maillage(mat), creerPanneau(texte, couleur, h));
        if (vitres.formes.length) groupe.add(vitres.maillage(monde.matVitres, false));
        groupe.applyMatrix4(surPlanete(angle, -.25, -.03).scale(new Vector3(1.25, 1.25, 1.25)));
        planete.add(groupe);
        return { angle, groupe, h, devant: [] };
    };
    const devant = (lieu, objet, decalage, pivot = 0, ecart = -.1) => {
        objet.applyMatrix4(surPlanete(lieu.angle + decalage, ecart, 0, pivot));
        planete.add(objet);
        lieu.devant.push(objet);
    };

    const base = poser(0, 'FaiChap', 0x17177a, garage);
    const tenues = [0xc3161c, 0x1c8a4c, 0xd9730d, 0x3f6fe0], bulles = {};
    const texture = (nom) => (bulles[nom] ??= bulle(nom));

    const arrets = etat.arrets.map((a, i) => {
        const rayures = a.toile ?? 0x5b6080; // un point de retrait de colis n'a pas de type : gris
        const lieu = poser((i + 1) * PAS, a.nom, rayures, (lot, vitres) => batiment(lot, vitres, a.variante ?? i, rayures));
        const plat = creerPlat(a, monde), signe = new Sprite(new SpriteMaterial({ map: texture(a.statut), depthTest: false }));
        plat.position.set(0, lieu.h + 1.92, .2);
        signe.scale.setScalar(.78);
        signe.position.set(.92, lieu.h + 2.68, .5);
        lieu.groupe.add(plat, signe);
        const chef = personnage(mat, { haut: etat.colis ? tenues[i % 4] : 0xffffff, bas: 0x32406e, coiffe: etat.colis ? 'cheveux' : 'toque', tablier: false });
        devant(lieu, chef.groupe, .095, .35);
        const cuisine = etat.colis ? null : marmite(monde);
        if (cuisine) devant(lieu, cuisine.groupe, .165, 0, -.085);
        return { ...lieu, plat, signe, chef, cuisine, statut: a.statut, y: lieu.h + 1.92 };
    });

    // La maison du client : posée au bout de la route au moment de l'arrivée.
    const chezVous = poser(0, etat.arrivee, 0x2121a3, maison, 2.05);
    const client = personnage(mat, { haut: 0xfec200, bas: 0x2121a3 });
    const recu = creerPlat(etat.arrets[0], monde);
    recu.scale.setScalar(.3);
    recu.position.set(0, 1.05, .42);
    recu.visible = false;
    client.groupe.add(recu);
    planete.add(client.groupe);
    const installer = (angle) => {
        chezVous.angle = angle;
        chezVous.groupe.matrix.copy(surPlanete(angle, -.25, -.03).scale(new Vector3(1.25, 1.25, 1.25)));
        chezVous.groupe.matrix.decompose(chezVous.groupe.position, chezVous.groupe.quaternion, chezVous.groupe.scale);
        client.groupe.matrix.copy(surPlanete(angle + .1, -.1, 0, .1));
        client.groupe.matrix.decompose(client.groupe.position, client.groupe.quaternion, client.groupe.scale);
        chezVous.groupe.visible = client.groupe.visible = true;
    };
    const fete = confettis(monde);

    /* ---------- Conduite ---------- */
    let angleMoto = 0, vitesse = 0, cible = 0, sens = 1, vue = 0, suivre = 1.8, elan = 0, libre = 0, tire = null, temps = 0;
    let croisiere = false, parti = false, arrive = false, action = null, file = [];

    const placeDe = (lieu) => lieu.angle - ECART;
    const enCours = () => arrets.filter((a) => !['recuperee', 'refusee'].includes(a.statut));
    const montrerArret = (a) => {
        a.signe.material.map = texture(a.statut);
        a.plat.visible = !['recuperee', 'refusee'].includes(a.statut);
        if (a.cuisine) a.cuisine.feu.visible = a.statut === 'cuisine';
    };

    /** Place tout directement dans l'état connu (premier affichage, ou animations coupées). */
    const placer = () => {
        action = null; file = []; vitesse = 0;
        etat.arrets.forEach((a, i) => { arrets[i].statut = a.statut; montrerArret(arrets[i]); });
        chezVous.groupe.visible = client.groupe.visible = false;
        croisiere = parti = etat.etape === 'route';
        arrive = etat.etape === 'livree';
        const faits = arrets.filter((a) => a.statut === 'recuperee');
        if (croisiere) angleMoto = (nb + 1.5) * PAS;
        else if (arrive) { installer((nb + 1) * PAS); angleMoto = placeDe(chezVous); recu.visible = true; }
        else if (!etat.livreur) angleMoto = placeDe(base);
        else angleMoto = placeDe(enCours()[0] ?? faits.at(-1) ?? base);
        cible = angleMoto;
        vue = suitMoto() ? angleMoto + (croisiere ? 0 : ECART * .6) : lieuVisite().angle;
        for (const l of [base, ...arrets]) cacher(l, parti);
        monde.sale = true;
    };
    const cacher = (lieu, oui) => { lieu.groupe.visible = !oui; for (const o of lieu.devant) o.visible = !oui; };

    // Avant le départ du livreur, la vue passe d'une cuisine à l'autre.
    const suitMoto = () => etat.livreur || croisiere || arrive || chezVous.groupe.visible;
    const lieuVisite = () => { const liste = enCours().length ? enCours() : arrets; return liste[Math.floor(temps / 6.5) % liste.length]; };

    const allerA = (angle) => ({ debut() { croisiere = false; cible = angle(); }, fini: () => Math.abs(cible - angleMoto) < .03 });
    const prendre = (a) => ({
        debut() {
            if (a.plat.visible) monde.lancerPlat(a.plat.clone(), a.plat.getWorldPosition(new Vector3()), monde.caisse);
            a.statut = 'recuperee';
            montrerArret(a);
        },
        fini: () => !monde.enVol(),
    });
    const livrer = () => [
        { debut() { installer(Math.ceil((angleMoto + 1.5) / PAS) * PAS); parti = true; }, fini: () => true },
        allerA(() => placeDe(chezVous)),
        {
            debut() {
                const mains = () => client.groupe.localToWorld(new Vector3(0, 1.15, .4));
                arrets.filter((a) => a.statut === 'recuperee').slice(0, 4).forEach((a, i) => {
                    const m = a.plat.clone();
                    m.visible = true;
                    monde.lancerPlat(m, monde.caisse(), mains, { delai: i * .3, echelles: [.3, .42], caisse: false, fini: () => { recu.visible = true; } });
                });
                arrive = true;
                fete.lancer();
            },
            fini: () => !monde.enVol(),
        },
    ];

    /** Nouvel état reçu du serveur : on rejoue ce qui a changé, dans l'ordre. */
    const appliquer = (nouveau) => {
        const ancien = etat;
        etat = nouveau;
        if (nouveau.arrets.length !== nb) return;
        if (calme || monde.fige) { placer(); return; }
        nouveau.arrets.forEach((n, i) => {
            if (n.statut === ancien.arrets[i].statut) return;
            if (n.statut === 'recuperee') file.push(allerA(() => placeDe(arrets[i])), prendre(arrets[i]));
            else { arrets[i].statut = n.statut; montrerArret(arrets[i]); }
        });
        if (nouveau.etape === 'livree' && ancien.etape !== 'livree') file.push(...livrer());
        else if (nouveau.etape === 'route' && ancien.etape !== 'route') file.push({ debut() { croisiere = parti = true; }, fini: () => true });
        else if (!['livree', 'route'].includes(nouveau.etape)) {
            const suivant = nouveau.arrets.findIndex((a) => !['recuperee', 'refusee'].includes(a.statut));
            if (!nouveau.livreur) file.push(allerA(() => placeDe(base)));
            else if (suivant >= 0) file.push(allerA(() => placeDe(arrets[suivant])));
        }
    };

    const avancer = (dt) => {
        temps += dt;
        if (!action && file.length) { action = file.shift(); action.debut(); }
        const reste = cible - angleMoto;
        const voulue = croisiere ? .36 : borner(reste * 2, .85);
        vitesse += (voulue - vitesse) * Math.min(1, dt * 3);
        angleMoto += vitesse * dt;
        if (croisiere) cible = angleMoto;
        if (action?.fini()) action = null;
        if (croisiere) sens = 1; else if (Math.abs(reste) > .2) sens = Math.sign(reste);

        // Vue : le doigt d'abord, puis retour automatique vers ce qui se passe.
        if (!tire) {
            if (libre > 0) { libre -= dt; vue += elan * dt; elan *= 1 - Math.min(1, dt * 3); } else {
                suivre = vers(suivre, suitMoto() ? 5 : 1.6, dt * .9);
                vue = vers(vue, suitMoto() ? angleMoto + (croisiere ? 0 : ECART * .6) : lieuVisite().angle + Math.sin(temps * .5) * .03, dt * suivre);
            }
        }
        planete.rotation.z = vue;
        piste.rotation.z = vue - angleMoto;
        nuages.rotation.z = vue * .55 + temps * .012;
        monde.conduire(dt, temps, vitesse, sens, borner((Math.abs(voulue) - Math.abs(vitesse)) * .16, .16));
        monde.animerPlats(dt);
        fete.animer(dt);

        // Une fois la route prise, les lieux quittés disparaissent derrière l'horizon.
        if (parti) for (const l of [base, ...arrets]) if (l.groupe.visible && Math.abs(vue - l.angle) > HORIZON) cacher(l, true);

        arrets.forEach((a, i) => {
            if (!a.groupe.visible) return;
            const t = temps + i * 1.7, cuit = a.statut === 'cuisine', salue = a.statut === 'prete';
            a.plat.position.y = a.y + Math.sin(t * 1.7) * .09;
            a.plat.rotation.y = Math.sin(t * .9) * .4;
            a.signe.scale.setScalar(.78 + (a.statut === 'attente' ? Math.sin(t * 4) * .05 : 0));
            cuisiner(a.chef, a.cuisine, t, dt, { cuit, salue });
        });
        if (client.groupe.visible) {
            client.bras[0].rotation.set(recu.visible ? -1.25 : 0, 0, recu.visible ? .25 : -2.5 - Math.sin(temps * 8) * .3);
            client.bras[1].rotation.set(0, 0, 2.55 + Math.sin(temps * 8) * .3);
        }
    };

    /* ---------- Gestes ---------- */
    toile.addEventListener('pointerdown', (e) => { tire = { x: e.clientX, t: performance.now() }; elan = 0; toile.setPointerCapture(e.pointerId); }, ecoute);
    toile.addEventListener('pointermove', (e) => {
        monde.souris = e.pointerType === 'mouse' ? e.clientX / monde.largeur - .5 : 0;
        if (!tire) return;
        const maintenant = performance.now(), delta = -(e.clientX - tire.x) * monde.parPixel();
        vue += delta;
        elan = borner(elan * .6 + (delta / Math.max(.008, (maintenant - tire.t) / 1000)) * .4, 3);
        tire = { x: e.clientX, t: maintenant };
        monde.sale = true;
    }, ecoute);
    const lacher = () => { if (tire) { tire = null; libre = 4; } };
    toile.addEventListener('pointerup', lacher, ecoute);
    toile.addEventListener('pointercancel', lacher, ecoute);

    const pause = section.querySelector('[data-pause]');
    const majPause = () => { section.classList.toggle('en-pause', monde.fige); pause.setAttribute('aria-label', monde.fige ? 'Reprendre l’animation' : 'Mettre l’animation en pause'); };
    monde.fige = calme;
    pause.hidden = calme;
    pause.addEventListener('click', () => { monde.fige = !monde.fige; majPause(); }, ecoute);
    majPause();

    const veille = new MutationObserver(() => appliquer(JSON.parse(source.dataset.scene)));
    veille.observe(source, { attributes: true, attributeFilter: ['data-scene'] });

    placer();
    monde.lancer(avancer);
    if (arrive && !calme) setTimeout(() => fete.lancer(), 900);

    return () => { veille.disconnect(); monde.arreter(); };
}
