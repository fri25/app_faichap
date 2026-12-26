/*
 * Le monde 3D de FaiChap, commun à l'accueil (tournee.js), à la page restaurant (devanture.js) et au suivi (suivi.js) :
 * planète, décor de Natitingou, bâtiments, livreur, personnages, lumière et boucle d'affichage.
 * Le décor est fusionné en quelques maillages pour rester léger sur les téléphones modestes.
 */
import {
    BoxGeometry, CanvasTexture, CapsuleGeometry, CircleGeometry, Color, ConeGeometry, CylinderGeometry, DirectionalLight,
    DoubleSide, Euler, Float32BufferAttribute, Group, HemisphereLight, IcosahedronGeometry, Matrix4, Mesh, MeshBasicMaterial,
    MeshLambertMaterial, PCFShadowMap, PerspectiveCamera, PlaneGeometry, Points, PointsMaterial, BufferGeometry, Quaternion,
    Scene, SphereGeometry, SRGBColorSpace, TextureLoader, TorusGeometry, Vector3, WebGLRenderer,
} from 'three';
import { mergeGeometries } from 'three/addons/utils/BufferGeometryUtils.js';

export const R = 10;
export const HAUT = new Vector3(0, 1, 0);
export const CIELS = {
    jour: { sol: 0xffffff, hemi: [0xfff6d8, 0xb9722e, 1.7], soleil: [0xfffbe8, 2.5], astre: 0xfffdf2, hauteur: 5.6, vitres: 0x2c3a68, nuages: 0xffffff },
    crepuscule: { sol: 0xfff0e4, hemi: [0xffd2b8, 0x9a4a5a, 2.1], soleil: [0xffb066, 2.6], astre: 0xffd23c, hauteur: 2.6, vitres: 0xffd76a, nuages: 0xff9a7a },
    nuit: { sol: 0xe6e8ff, hemi: [0xb4b8ff, 0x3a3a86, 1.9], soleil: [0xd5dcff, 1.5], astre: 0xfff3c9, hauteur: 5.6, vitres: 0xffd76a, nuages: 0x5a5ad8 },
};
const MURS = [0xf4ead6, 0xe9795a, 0x3f6fe0, 0xffd35a, 0x5fb58a, 0xf0a7a0, 0xd9d4f5, 0xe8b27c];
// Façades des stands : teintes neutres, pour que la couleur du type (auvent, enseigne) se lise d'abord.
const FACADES = [0xf4ead6, 0xffdf8a, 0xecc396, 0xe3dcf2, 0xf6d3c0];

/* ---------- Outils ---------- */

// Hasard reproductible : le même décor à chaque visite.
function hasard(graine) {
    return () => {
        graine = (graine + 0x6d2b79f5) | 0;
        let t = Math.imul(graine ^ (graine >>> 15), 1 | graine);
        t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

/** Accumule des formes colorées puis les fusionne en un seul maillage. */
export class Lot {
    formes = [];

    base = new Matrix4();

    ajouter(geo, couleur, [x, y, z] = [0, 0, 0], [rx, ry, rz] = [0, 0, 0], [sx, sy, sz] = [1, 1, 1]) {
        const g = (geo.index ? geo.toNonIndexed() : geo.clone());
        g.deleteAttribute('uv');
        const m = new Matrix4().makeRotationFromEuler(new Euler(rx, ry, rz));
        m.scale(new Vector3(sx, sy, sz)).setPosition(x, y, z).premultiply(this.base);
        g.applyMatrix4(m);
        g.computeVertexNormals();
        const c = new Color(couleur);
        const n = g.attributes.position.count;
        const couleurs = new Float32Array(n * 3);
        for (let i = 0; i < n; i++) c.toArray(couleurs, i * 3);
        g.setAttribute('color', new Float32BufferAttribute(couleurs, 3));
        this.formes.push(g);
        return this;
    }

    /** Tige arrondie entre deux points (membres, fourche, guidon). */
    tige(a, b, rayon, couleur, segments = 6) {
        const va = new Vector3(...a), vb = new Vector3(...b), axe = vb.clone().sub(va);
        const g = new CapsuleGeometry(rayon, axe.length(), 3, segments).applyQuaternion(new Quaternion().setFromUnitVectors(HAUT, axe.clone().normalize()));
        return this.ajouter(g, couleur, va.add(vb).multiplyScalar(.5).toArray());
    }

    maillage(materiau, ombre = true) {
        const m = new Mesh(mergeGeometries(this.formes), materiau);
        m.castShadow = m.receiveShadow = ombre;
        this.formes = [];
        return m;
    }
}

/** Repère posé sur la planète : angle le long de la route, écart latéral (négatif = derrière). */
export function surPlanete(angle, ecart, altitude = 0, pivot = 0) {
    const n = new Vector3(Math.cos(ecart) * Math.sin(angle), Math.cos(ecart) * Math.cos(angle), Math.sin(ecart));
    const q = new Quaternion().setFromAxisAngle(new Vector3(0, 0, 1), -angle)
        .multiply(new Quaternion().setFromAxisAngle(new Vector3(1, 0, 0), ecart))
        .multiply(new Quaternion().setFromAxisAngle(HAUT, pivot));
    return new Matrix4().compose(n.multiplyScalar(R + altitude), q, new Vector3(1, 1, 1));
}

/* ---------- Décor ---------- */

function sol() {
    const g = new IcosahedronGeometry(R, 26);
    const p = g.attributes.position, couleurs = new Float32Array(p.count * 3);
    const herbe = new Color(0x3fa35a), clair = new Color(0x86c25a), terre = new Color(0xd98a45);
    const bruit = (v) => Math.sin(v.x * .9 + 1.3) * Math.cos(v.y * .8) + Math.sin(v.z * 1.3 + v.x * .5) * .7;
    const v = new Vector3(), milieu = new Vector3(), c = new Color();
    for (let i = 0; i < p.count; i += 3) {
        milieu.set(0, 0, 0);
        for (let k = 0; k < 3; k++) milieu.add(v.fromBufferAttribute(p, i + k));
        milieu.divideScalar(3);
        const b = bruit(milieu);
        c.copy(herbe).lerp(clair, Math.min(1, Math.max(0, b * .5 + .5)));
        if (b > .95) c.lerp(terre, .85);
        for (let k = 0; k < 3; k++) {
            c.toArray(couleurs, (i + k) * 3);
            v.fromBufferAttribute(p, i + k);
            const loin = Math.min(1, Math.max(0, (Math.abs(v.z) - 1.6) / 3));
            v.multiplyScalar(1 + bruit(v) * .012 * loin);
            p.setXYZ(i + k, v.x, v.y, v.z);
        }
    }
    g.setAttribute('color', new Float32BufferAttribute(couleurs, 3));
    g.computeVertexNormals();
    return g;
}

export const G = {
    boite: new BoxGeometry(1, 1, 1),
    cylindre: new CylinderGeometry(1, 1, 1, 10),
    cone: new ConeGeometry(1, 1, 9),
    boule: new IcosahedronGeometry(1, 1),
    caillou: new IcosahedronGeometry(1, 0),
};

function arbre(lot, alea, taille = 1) {
    const vert = [0x2f8a4b, 0x57a845, 0x1f7a52, 0x8dbb3c][Math.floor(alea() * 4)];
    lot.ajouter(G.cylindre, 0x7a4a2b, [0, .3 * taille, 0], undefined, [.07 * taille, .6 * taille, .07 * taille]);
    lot.ajouter(G.caillou, vert, [0, .85 * taille, 0], [alea(), alea() * 3, 0], [.42 * taille, .48 * taille, .42 * taille]);
}

function baobab(lot, alea) {
    lot.ajouter(new CylinderGeometry(.2, .42, 1.7, 9), 0x9a6a4a, [0, .85, 0]);
    for (let i = 0; i < 6; i++) {
        const a = i * 1.05 + alea() * .4, l = .75 + alea() * .25;
        const bout = [Math.cos(a) * l, 2 + alea() * .35, Math.sin(a) * l];
        lot.tige([0, 1.55, 0], bout, .07, 0x9a6a4a, 5);
        lot.ajouter(G.caillou, 0x6fae44, bout, [a, a, 0], [.36, .2, .36]);
    }
}

/** Tata Somba : maison-forteresse en terre de l'Atacora, avec ses greniers coiffés de paille. */
function tata(lot) {
    const terre = 0xb9653a, fonce = 0x8f4526, paille = 0xe0b352;
    const tours = [[-.95, .55, 1.5], [.95, .55, 1.5], [-.8, -.6, 1.75], [.8, -.6, 1.75], [0, -.85, 1.3]];
    lot.ajouter(G.boite, terre, [0, .55, 0], undefined, [1.9, 1.1, 1.3]);
    lot.ajouter(G.boite, fonce, [0, 1.12, 0], undefined, [1.7, .07, 1.1]);
    for (const [x, z, h] of tours) {
        lot.ajouter(new CylinderGeometry(.36, .46, h, 11), terre, [x, h / 2, z]);
        lot.ajouter(new CylinderGeometry(.45, .455, .1, 11), fonce, [x, h * .42, z], undefined, [.98, 1, .98]);
        lot.ajouter(new ConeGeometry(.56, .72, 11), paille, [x, h + .32, z]);
    }
    lot.ajouter(G.boite, 0x3a1c10, [0, .36, .66], undefined, [.36, .72, .05]);
    for (const x of [-.42, .42]) lot.ajouter(G.boite, 0x3a1c10, [x, .78, .66], undefined, [.13, .13, .05]);
}

export function decor(nbArrets) {
    const alea = hasard(1709), lot = new Lot(), pas = (Math.PI * 2) / nbArrets;
    const poser = (angle, ecart, pivot, fn, altitude = -.04) => { lot.base = surPlanete(angle, ecart, altitude, pivot); fn(); };

    // Chaîne de l'Atacora, au loin derrière la ville.
    for (let i = 0; i < 26; i++) {
        const h = 2 + alea() * 2.6;
        poser(i * .2417 + alea() * .12, -.58 - alea() * .16, alea() * 3, () => {
            lot.ajouter(new ConeGeometry(1.5 + alea() * .9, h, 6), [0x8a5a7a, 0xa8605a, 0x6f5a96][i % 3], [0, h / 2 - .3, 0]);
        });
    }
    // Entre deux restaurants : Tata Somba, baobabs, bosquets.
    for (let i = 0; i < nbArrets; i++) {
        const milieu = (i + .5) * pas;
        poser(milieu, -.27, 0, () => (i % 2 ? baobab(lot, alea) : tata(lot)));
        poser(milieu + .17, -.4, 0, () => baobab(lot, alea));
        for (const d of [-.17, .19, -.23]) poser(milieu + d, -.14 - alea() * .2, 0, () => arbre(lot, alea, .8 + alea() * .5));
    }
    // Bord de route, côté spectateur : bas, pour ne pas cacher la moto.
    for (let i = 0; i < 70; i++) {
        poser(alea() * Math.PI * 2, .1 + alea() * .06, alea() * 3, () => {
            const t = .1 + alea() * .13;
            lot.ajouter(G.caillou, alea() > .3 ? 0x58a548 : 0xd9c3a0, [0, t * .5, 0], [alea(), 0, 0], [t * 1.4, t, t]);
        });
    }
    // Face avant de la planète : quartiers et bosquets.
    for (let i = 0; i < 150; i++) {
        const ecart = .24 + alea() * .85;
        poser(alea() * Math.PI * 2, ecart, 0, () => {
            if (alea() > .24) arbre(lot, alea, .55 + alea() * .5);
            else {
                const h = .4 + alea() * .25;
                lot.ajouter(G.boite, MURS[Math.floor(alea() * MURS.length)], [0, h / 2, 0], undefined, [.75, h, .6]);
                lot.ajouter(new ConeGeometry(.66, .36, 4), 0xa8432b, [0, h + .16, 0], [0, Math.PI / 4, 0]);
            }
        });
    }
    // Arrière et dessous, vus quand la planète bascule.
    lot.base = new Matrix4();
    return lot;
}

function route(lot) {
    const couche = Math.PI / 2;
    lot.ajouter(new CylinderGeometry(R + .012, R + .012, 1.75, 150, 1, true), 0xc8713c, [0, 0, 0], [couche, 0, 0]);
    lot.ajouter(new CylinderGeometry(R + .035, R + .035, 1.15, 150, 1, true), 0x34345f, [0, 0, 0], [couche, 0, 0]);
    for (let i = 0; i < 60; i++) {
        lot.base = surPlanete((i / 60) * Math.PI * 2, 0, .04);
        lot.ajouter(G.boite, 0xfff1c4, [0, 0, 0], undefined, [.45, .02, .07]);
    }
    lot.base = new Matrix4();
}

/* ---------- Restaurants ---------- */

function enseigne(texte, fond) {
    const c = document.createElement('canvas');
    c.width = 512; c.height = 112;
    const x = c.getContext('2d');
    x.fillStyle = fond; x.fillRect(0, 0, 512, 112);
    x.strokeStyle = '#fff'; x.lineWidth = 6; x.strokeRect(9, 9, 494, 94);
    let taille = 62;
    do x.font = `italic 800 ${taille--}px Epilogue, sans-serif`; while (x.measureText(texte).width > 455 && taille > 20);
    x.fillStyle = '#fff'; x.textAlign = 'center'; x.textBaseline = 'middle';
    x.fillText(texte, 256, 61);
    const t = new CanvasTexture(c);
    t.colorSpace = SRGBColorSpace;
    t.anisotropy = 4;
    return t;
}

function pastille(icone) {
    const c = document.createElement('canvas');
    c.width = c.height = 256;
    const x = c.getContext('2d');
    x.fillStyle = '#fff5cc'; x.fillRect(0, 0, 256, 256);
    x.font = '140px sans-serif'; x.textAlign = 'center'; x.textBaseline = 'middle';
    x.fillText(icone, 128, 140);
    const t = new CanvasTexture(c);
    t.colorSpace = SRGBColorSpace;
    return t;
}

/** Stand du partenaire n° i ; « toile » est la couleur de son type (PartnerType). Fermé, son rideau de fer est baissé. */
export function batiment(lot, vitres, i, toile, ferme = false) {
    const mur = FACADES[i % FACADES.length], h = 1.55 + (i % 3) * .12;
    lot.ajouter(G.boite, mur, [0, h / 2, 0], undefined, [2.7, h, 1.5]);
    lot.ajouter(G.boite, 0xffffff, [0, h + .05, 0], undefined, [2.86, .12, 1.64]);
    lot.ajouter(G.boite, 0x6b4630, [-.85, .5, .76], undefined, [.52, 1, .05]);
    lot.ajouter(G.boite, 0xffffff, [.42, .74, .755], undefined, [1.36, .72, .05]);
    if (ferme) for (let k = 0; k < 6; k++) lot.ajouter(G.boite, k % 2 ? 0x9da1b5 : 0xc4c7d4, [.42, .44 + k * .12, .79], undefined, [1.4, .12, .05]);
    else vitres.ajouter(G.boite, 0xffffff, [.42, .74, .77], undefined, [1.24, .6, .05]);
    // Auvent rayé
    for (let b = 0; b < 8; b++) lot.ajouter(G.boite, b % 2 ? 0xffffff : toile, [-1.19 + b * .34, 1.2, 1.02], [.42, 0, 0], [.34, .05, .66]);
    for (const x of [-1.3, 1.3]) lot.tige([x, 0, 1.28], [x, 1.06, 1.28], .025, 0x6b4630, 5);
    // Table et tabourets
    lot.ajouter(G.cylindre, 0xffffff, [.85, .36, 1.42], undefined, [.24, .04, .24]);
    lot.ajouter(G.cylindre, 0x6b4630, [.85, .18, 1.42], undefined, [.04, .36, .04]);
    for (const x of [.5, 1.2]) lot.ajouter(G.cylindre, toile, [x, .12, 1.42], undefined, [.11, .24, .11]);
    return h;
}

/* ---------- Livreur ---------- */

function moto(mat, logo) {
    const groupe = new Group(), corps = new Group(), lot = new Lot();
    const bleu = 0x2a2ac8, noir = 0x1b1b30, gris = 0xa9adc4, peau = 0x6a3f28, jaune = 0xfec200, jean = 0x32406e;

    lot.ajouter(new SphereGeometry(1, 12, 8), bleu, [.14, .9, 0], [0, 0, -.12], [.34, .17, .16]);
    lot.tige([-.72, .88, 0], [-.12, .86, 0], .085, noir, 8);
    lot.ajouter(G.boite, gris, [.04, .54, 0], [0, 0, .15], [.4, .3, .22]);
    lot.tige([-.66, .36, 0], [-.1, .56, 0], .05, noir).tige([.34, .84, 0], [.04, .5, 0], .05, bleu);
    lot.tige([-.66, .36, .13], [-.5, .84, .1], .03, gris).tige([-.66, .36, -.13], [-.5, .84, -.1], .03, gris);
    for (const z of [-.1, .1]) lot.tige([.68, .36, z], [.42, 1.08, z], .035, gris);
    lot.tige([.4, 1.13, -.3], [.4, 1.13, .3], .03, noir);
    lot.tige([-.82, .33, .17], [.02, .38, .17], .055, gris, 8);
    lot.ajouter(new TorusGeometry(.42, .055, 6, 12, Math.PI * .75), bleu, [.68, .36, 0], [0, 0, .35], [1, 1, 1.6]);
    lot.ajouter(new TorusGeometry(.42, .055, 6, 12, Math.PI * .7), bleu, [-.66, .36, 0], [0, 0, .75], [1, 1, 1.6]);
    lot.ajouter(new SphereGeometry(.13, 10, 8), 0xfff6cf, [.56, .98, 0]);
    lot.ajouter(G.boite, 0xe0242b, [-.95, .84, 0], undefined, [.06, .1, .2]);

    for (const z of [-1, 1]) {
        lot.tige([-.2, 1.02, .1 * z], [.18, .82, .2 * z], .09, jean, 8).tige([.18, .82, .2 * z], [.02, .44, .2 * z], .07, jean, 8);
        lot.ajouter(G.boite, noir, [.08, .36, .2 * z], undefined, [.26, .1, .13]);
        lot.tige([.02, 1.58, .19 * z], [.2, 1.3, .29 * z], .065, bleu, 8).tige([.2, 1.3, .29 * z], [.39, 1.16, .24 * z], .055, bleu, 8);
        lot.ajouter(G.boule, peau, [.4, 1.16, .24 * z], undefined, [.07, .07, .07]);
    }
    lot.ajouter(new CapsuleGeometry(.19, .42, 4, 10), bleu, [-.09, 1.32, 0], [0, 0, -.32], [1, 1, 1.12]);
    lot.ajouter(new CylinderGeometry(.2, .2, .08, 12), jaune, [-.1, 1.32, 0], [0, 0, -.32], [1.02, 1, 1.13]);
    lot.ajouter(new SphereGeometry(.17, 12, 10), peau, [.13, 1.84, 0]);
    lot.ajouter(new SphereGeometry(.235, 16, 10, 0, Math.PI * 2, 0, Math.PI * .62), jaune, [.09, 1.88, 0], [0, 0, .22]);
    lot.ajouter(new SphereGeometry(.21, 12, 8), noir, [.15, 1.87, 0], undefined, [.92, .42, .86]);

    // Caisse de livraison ouverte sur le dessus ; le couvercle s'ouvre quand un plat arrive.
    lot.ajouter(G.boite, jaune, [-.74, 1.26, 0], undefined, [.68, .62, .68]);
    lot.ajouter(G.boite, noir, [-.72, .94, 0], undefined, [.6, .05, .4]);
    corps.add(lot.maillage(mat));
    const couvercle = new Group();
    couvercle.position.set(-1.1, 1.58, 0);
    couvercle.add(new Lot().ajouter(G.boite, 0xe0a800, [.36, .03, 0], undefined, [.74, .08, .74]).maillage(mat));
    corps.add(couvercle);
    const plaque = new MeshBasicMaterial({ map: logo });
    for (const z of [-1, 1]) {
        const p = new Mesh(new PlaneGeometry(.58, .3), plaque);
        p.position.set(-.74, 1.27, .345 * z);
        if (z < 0) p.rotation.y = Math.PI;
        corps.add(p);
    }

    const roues = [-.66, .68].map((x) => {
        const l = new Lot().ajouter(new TorusGeometry(.29, .085, 8, 20), noir).ajouter(new CylinderGeometry(.08, .08, .16, 8), gris, [0, 0, 0], [Math.PI / 2, 0, 0]);
        for (let k = 0; k < 3; k++) l.ajouter(G.boite, gris, [0, 0, 0], [0, 0, (k * Math.PI) / 3], [.54, .035, .05]);
        const r = new Group();
        r.position.set(x, .36, 0);
        r.add(l.maillage(mat));
        groupe.add(r);
        return r;
    });
    groupe.add(corps);

    const phare = new Mesh(new ConeGeometry(.75, 3, 16, 1, true).translate(0, -1.5, 0), new MeshBasicMaterial({ color: 0xffe9a0, transparent: true, opacity: .22, depthWrite: false, side: DoubleSide }));
    phare.position.set(.62, .98, 0);
    phare.rotation.z = Math.PI / 2 - .14;
    corps.add(phare);

    return { groupe, corps, roues, couvercle, phare };
}

/* ---------- Plats, personnages, bulles ---------- */

const rondPlat = new CircleGeometry(.98, 40), dessousPlat = new CylinderGeometry(1.14, .92, .13, 36).rotateX(Math.PI / 2);

/** Remplace le pictogramme par la photo dès qu'elle est prête ; un réseau qui flanche a droit à deux autres essais. */
function poserPhoto(face, image, monde, essais = 2) {
    monde.images.load(image, (photo) => {
        photo.colorSpace = SRGBColorSpace;
        face.map.dispose();
        face.map = photo;
        monde.sale = true;
    }, undefined, () => { if (essais) setTimeout(() => monde.ecoute.signal.aborted || poserPhoto(face, image, monde, essais - 1), 3000); });
}

/** Assiette recto verso avec la photo du plat (ou un pictogramme, le temps qu'elle arrive). */
export function creerPlat({ image, icone }, monde) {
    const plat = new Group();
    const face = new MeshBasicMaterial({ map: pastille(icone ?? '🍽️') });
    if (image) poserPhoto(face, image, monde);
    const bord = new Mesh(dessousPlat, new MeshLambertMaterial({ color: 0xffffff }));
    bord.castShadow = true;
    for (const z of [1, -1]) {
        const f = new Mesh(rondPlat, face);
        f.position.z = .075 * z;
        if (z < 0) f.rotation.y = Math.PI;
        plat.add(f);
    }
    plat.add(bord);
    return plat;
}

export function creerPanneau(texte, couleur, h) {
    const panneau = new Mesh(new PlaneGeometry(2.5, .55), new MeshBasicMaterial({ map: enseigne(texte, `#${new Color(couleur).getHexString()}`) }));
    panneau.position.set(0, h + .52, .5);
    return panneau;
}

/** Petit personnage debout, bras articulés. */
export function personnage(mat, { haut, bas, peau = 0x5d3724, coiffe = 'cheveux', tablier = false }) {
    const groupe = new Group(), lot = new Lot();
    for (const x of [-.11, .11]) {
        lot.tige([x, .1, 0], [x, .68, 0], .085, bas, 8).ajouter(G.boite, 0x1b1b30, [x, .05, .05], undefined, [.15, .1, .26]);
        lot.ajouter(G.boule, 0x14142b, [x * .62, 1.6, .175], undefined, [.026, .034, .02]);
    }
    lot.ajouter(new CapsuleGeometry(.215, .4, 4, 10), haut, [0, 1.02, 0]);
    if (tablier) lot.ajouter(G.boite, 0xffffff, [0, .9, .195], undefined, [.32, .56, .05]);
    lot.ajouter(new SphereGeometry(.195, 14, 10), peau, [0, 1.57, 0]);
    if (coiffe === 'toque') {
        lot.ajouter(new CylinderGeometry(.18, .175, .16, 12), 0xffffff, [0, 1.76, 0]).ajouter(new SphereGeometry(.24, 10, 7), 0xffffff, [0, 1.92, 0], undefined, [1, .62, 1]);
    } else {
        lot.ajouter(new SphereGeometry(.22, 10, 8), 0x20140f, [0, 1.65, -.05]);
    }
    groupe.add(lot.maillage(mat));
    const bras = [-1, 1].map((c) => {
        const b = new Group();
        b.position.set(.25 * c, 1.25, 0);
        b.add(new Lot().tige([0, 0, 0], [.05 * c, -.25, .03], .068, haut, 8).tige([.05 * c, -.25, .03], [.05 * c, -.46, .1], .052, peau, 8).ajouter(G.boule, peau, [.05 * c, -.5, .12], undefined, [.065, .065, .065]).maillage(mat));
        groupe.add(b);
        return b;
    });
    return { groupe, bras };
}

/** Marmite sur trois pierres, avec son feu et sa vapeur. */
export function marmite(monde) {
    const groupe = new Group(), lot = new Lot();
    for (let i = 0; i < 3; i++) lot.ajouter(G.caillou, 0x7d7f92, [Math.cos(i * 2.1 + .5) * .3, .1, Math.sin(i * 2.1 + .5) * .3], [i, i, 0], [.13, .13, .13]);
    lot.ajouter(new CylinderGeometry(.36, .27, .36, 14), 0x2b2b3d, [0, .4, 0]).ajouter(new TorusGeometry(.36, .035, 6, 16), 0x4a4a62, [0, .58, 0], [Math.PI / 2, 0, 0]);
    lot.ajouter(new CircleGeometry(.33, 14), 0xe8702a, [0, .575, 0], [-Math.PI / 2, 0, 0]);
    groupe.add(lot.maillage(monde.mat));
    const feu = new Group();
    for (const [x, h, c] of [[-.1, .26, 0xff7a1a], [.1, .3, 0xffb020], [0, .34, 0xff5a1a]]) {
        const f = new Mesh(new ConeGeometry(.09, h, 6).translate(0, h / 2, 0), new MeshBasicMaterial({ color: c }));
        f.position.set(x, .02, .2);
        feu.add(f);
    }
    const vapeur = Array.from({ length: 5 }, (_, i) => {
        const v = new Mesh(G.boule, new MeshLambertMaterial({ color: 0xffffff, emissive: 0x777777, transparent: true, depthWrite: false }));
        v.userData.t = i / 5;
        groupe.add(v);
        return v;
    });
    groupe.add(feu);
    return { groupe, feu, vapeur };
}

/** Un cuisinier au travail : il remue la marmite (« cuit ») ou fait signe que c'est prêt (« salue »). */
export function cuisiner(chef, cuisine, t, dt, { cuit = false, salue = false } = {}) {
    const [g, d] = chef.bras;
    g.rotation.set(cuit ? -.5 : 0, 0, cuit ? 0 : -.1);
    d.rotation.set(cuit ? -1.15 + Math.sin(t * 3.4) * .16 : 0, 0, salue ? 2.55 + Math.sin(t * 7) * .3 : cuit ? .55 + Math.cos(t * 3.4) * .22 : .1);
    if (!cuisine) return;
    cuisine.feu.children.forEach((f, k) => f.scale.set(1, .8 + Math.sin(t * 11 + k * 2) * .28, 1));
    for (const v of cuisine.vapeur) {
        v.visible = cuit;
        v.userData.t = (v.userData.t + dt * .42) % 1;
        const u = v.userData.t;
        v.position.set(Math.sin(u * 7) * .13, .68 + u * 1.5, 0);
        v.scale.setScalar(.09 + u * .17);
        v.material.opacity = (1 - u) * .7;
    }
}

const BULLES = {
    attente: ['#5f6078', (x) => { for (const d of [-26, 0, 26]) { x.beginPath(); x.arc(64 + d, 64, 8, 0, 7); x.fill(); } }],
    acceptee: ['#2121a3', coche],
    cuisine: ['#d9730d', (x) => { x.beginPath(); x.moveTo(64, 26); x.bezierCurveTo(70, 46, 94, 56, 92, 78); x.bezierCurveTo(90, 100, 38, 100, 36, 78); x.bezierCurveTo(35, 66, 46, 60, 48, 48); x.bezierCurveTo(56, 52, 62, 42, 64, 26); x.fill(); }],
    // Cloche de service : le plat attend au comptoir.
    prete: ['#fec200', (x) => { x.fillStyle = x.strokeStyle = '#14142b'; x.beginPath(); x.arc(64, 78, 27, Math.PI, 0); x.fill(); x.fillRect(31, 83, 66, 8); x.beginPath(); x.arc(64, 46, 6, 0, 7); x.fill(); }],
    recuperee: ['#1c8a4c', coche],
    refusee: ['#14142b', (x) => { x.beginPath(); x.moveTo(44, 44); x.lineTo(84, 84); x.moveTo(84, 44); x.lineTo(44, 84); x.stroke(); }],
};
function coche(x) { x.beginPath(); x.moveTo(40, 66); x.lineTo(58, 84); x.lineTo(90, 46); x.stroke(); }

/** Bulle d'état toujours tournée vers le client. */
export function bulle(etat) {
    const [couleur, dessin] = BULLES[etat], c = document.createElement('canvas');
    c.width = c.height = 128;
    const x = c.getContext('2d');
    x.beginPath(); x.arc(64, 64, 60, 0, 7); x.fillStyle = '#fff'; x.fill();
    x.beginPath(); x.arc(64, 64, 50, 0, 7); x.fillStyle = couleur; x.fill();
    x.fillStyle = x.strokeStyle = '#fff'; x.lineWidth = 13; x.lineCap = x.lineJoin = 'round';
    dessin(x);
    const t = new CanvasTexture(c);
    t.colorSpace = SRGBColorSpace;
    return t;
}

/* ---------- Monde commun ---------- */

/**
 * Prépare la planète, le ciel, la lumière, le livreur et la boucle d'affichage.
 * « recul » : distance de la caméra ; « largeur » : largeur minimale visible sur un écran étroit.
 * Renvoie null si l'appareil doit garder l'image fixe (pas de WebGL, économie de données).
 */
export async function creerMonde(section, { recul = 21, largeur = 7.4 } = {}) {
    if (navigator.connection?.saveData) return null;
    const toile = section.querySelector('canvas');
    let rendu;
    try {
        rendu = new WebGLRenderer({ canvas: toile, alpha: true, antialias: true, powerPreference: 'low-power' });
    } catch {
        return null;
    }
    await document.fonts?.load('italic 800 60px Epilogue').catch(() => {});
    rendu.shadowMap.enabled = true;
    rendu.shadowMap.type = PCFShadowMap;

    const scene = new Scene(), camera = new PerspectiveCamera(30, 1, 1, 90), planete = new Group(), piste = new Group(), nuages = new Group();
    const mat = new MeshLambertMaterial({ vertexColors: true }), matVitres = new MeshBasicMaterial(), images = new TextureLoader();
    scene.add(planete, piste, nuages);

    const terrain = new Mesh(sol(), mat), lotSol = new Lot();
    terrain.receiveShadow = true;
    route(lotSol);
    const chaussee = lotSol.maillage(mat);
    chaussee.castShadow = false;
    planete.add(terrain, chaussee);

    // Nuages, astre, étoiles
    const alea = hasard(7), lotNuages = new Lot(), matNuages = new MeshLambertMaterial({ emissive: 0x555555 });
    for (let i = 0; i < 11; i++) {
        lotNuages.base = surPlanete(i * .571 + alea() * .2, -.42 - alea() * .2, 4.6 + alea() * 1.7);
        for (let k = 0; k < 4; k++) lotNuages.ajouter(G.boule, 0xffffff, [k * .62 - .9, Math.sin(k * 1.4) * .2, alea() * .3], undefined, [.62 - Math.abs(k - 1.4) * .13, .4, .42]);
    }
    nuages.add(lotNuages.maillage(matNuages, false));
    const astre = new Mesh(new SphereGeometry(2.1, 32, 20), new MeshBasicMaterial());
    const points = new Float32Array(360);
    for (let i = 0; i < 120; i++) points.set([(alea() - .5) * 60, R - 2 + alea() * 22, -26], i * 3);
    const etoiles = new Points(new BufferGeometry().setAttribute('position', new Float32BufferAttribute(points, 3)), new PointsMaterial({ color: 0xffffff, size: 2.2, sizeAttenuation: false }));
    scene.add(astre, etoiles);

    // Livreur et poussière, sur une piste qui peut s'écarter du sommet de la planète
    const logo = await images.loadAsync('/images/logo-blanc.png').then((t) => {
        const c = document.createElement('canvas');
        c.width = 256; c.height = 132;
        const x = c.getContext('2d'), l = 216, h = (l * t.image.height) / t.image.width;
        x.fillStyle = '#2121a3'; x.fillRect(0, 0, 256, 132);
        x.drawImage(t.image, 20, (132 - h) / 2, l, h);
        const s = new CanvasTexture(c);
        s.colorSpace = SRGBColorSpace;
        return s;
    }).catch(() => null);
    if (!section.isConnected) { rendu.dispose(); return null; }
    const livreur = moto(mat, logo), g = livreur.groupe;
    g.scale.setScalar(1.12);
    g.position.set(0, R + .04, .12);
    piste.add(g);
    const poussieres = Array.from({ length: 12 }, () => {
        const m = new Mesh(G.caillou, new MeshLambertMaterial({ color: 0xf3d3a6, transparent: true }));
        m.visible = false;
        piste.add(m);
        return { m, vie: 0 };
    });

    const hemi = new HemisphereLight(), soleil = new DirectionalLight();
    soleil.position.set(-7, R + 13, 11);
    soleil.target.position.set(0, R, 0);
    soleil.castShadow = true;
    soleil.shadow.mapSize.set(1024, 1024);
    Object.assign(soleil.shadow.camera, { left: -13, right: 13, top: 8, bottom: -9, near: 1, far: 40 });
    soleil.shadow.normalBias = .05;
    scene.add(hemi, soleil, soleil.target);

    const calme = matchMedia('(prefers-reduced-motion: reduce)').matches, fin = new AbortController();
    let dpr = Math.min(devicePixelRatio || 1, innerWidth < 768 ? 1.75 : 2);
    let decalage = 0, image = 0, avant = 0, lent = 0, compte = 0, visible = true, cam = 0, ouverture = 0, avancer = () => {}, arrete = false;
    let vols = [];

    const monde = {
        toile, scene, camera, planete, piste, nuages, mat, matVitres, images, livreur, calme,
        ecoute: { signal: fin.signal },
        sale: true, // l'image affichée n'est plus à jour
        fige: false, // pause demandée : plus aucun mouvement
        heure: section.dataset.heure,
        largeur: 1, hauteur: 1, distance: 22, souris: 0,

        eclairer(h) {
            const c = CIELS[h];
            section.classList.remove(...Object.keys(CIELS).map((x) => `ciel-${x}`));
            section.classList.add(`ciel-${h}`);
            hemi.color.set(c.hemi[0]); hemi.groundColor.set(c.hemi[1]); hemi.intensity = c.hemi[2];
            soleil.color.set(c.soleil[0]); soleil.intensity = c.soleil[1];
            mat.color.set(c.sol); matVitres.color.set(c.vitres); matNuages.color.set(c.nuages); astre.material.color.set(c.astre);
            etoiles.visible = livreur.phare.visible = h === 'nuit';
            monde.heure = h;
            placerAstre();
            monde.sale = true;
        },

        /** Radians parcourus sur la planète pour un pixel glissé à l'écran. */
        parPixel: () => (.536 * monde.distance * camera.aspect) / monde.largeur / R,

        /** Anime la moto : roues, suspension, demi-tour, cabrage, poussière. */
        conduire(dt, temps, vitesse, sens, cabre) {
            const allure = Math.min(1, Math.abs(vitesse));
            g.rotation.y += ((sens > 0 ? 0 : Math.PI) - g.rotation.y) * Math.min(1, dt * 7);
            for (const r of livreur.roues) r.rotation.z -= Math.abs(vitesse) * R / .4 * dt;
            livreur.corps.position.y = Math.sin(temps * 26) * .012 * (allure + .25);
            g.rotation.z += (cabre - g.rotation.z) * Math.min(1, dt * 6);
            g.position.y += (R + .04 - g.position.y) * Math.min(1, dt * 8);
            for (const f of poussieres) {
                if (f.vie > 0) {
                    f.vie -= dt * 1.7;
                    f.m.position.x -= vitesse * R * dt * .8;
                    f.m.position.y += dt * .5;
                    f.m.scale.setScalar(.09 + (1 - f.vie) * .22);
                    f.m.material.opacity = Math.max(0, f.vie * .75);
                    f.m.visible = f.vie > 0;
                } else if (allure > .22 && Math.random() < dt * 9) {
                    f.vie = 1;
                    f.m.position.set(-.85 * sens, R + .16, .15 + (Math.random() - .5) * .25);
                }
            }
        },

        caisse: () => livreur.corps.localToWorld(new Vector3(-.74, 1.55, 0)),

        /** Fait voler un plat d'un point à un autre (« vers » est relu à chaque image : la moto bouge). */
        lancerPlat(m, de, vers, { delai = 0, echelles = [1.15, .27], caisse = true, ouvre = true, fini } = {}) {
            m.position.copy(de);
            m.scale.setScalar(echelles[0]);
            m.visible = delai === 0;
            scene.add(m);
            vols.push({ m, de, vers, delai, echelles, caisse, ouvre, fini, t: 0 });
        },
        enVol: () => vols.length > 0,
        animerPlats(dt) {
            for (const v of vols) {
                if (v.delai > 0) { v.delai -= dt; continue; }
                v.m.visible = true;
                v.t = Math.min(1, v.t + dt / .85);
                const t = v.t;
                v.m.position.lerpVectors(v.de, v.vers(), t * t * (3 - 2 * t));
                v.m.position.y += Math.sin(t * Math.PI) * 1.3;
                v.m.rotation.set(t * Math.PI * .5, t * Math.PI * 4, 0);
                v.m.scale.setScalar(v.echelles[0] + (v.echelles[1] - v.echelles[0]) * t);
                if (t === 1) {
                    scene.remove(v.m);
                    if (v.caisse) g.position.y = R - .06; // la suspension encaisse
                    v.fini?.();
                }
            }
            vols = vols.filter((v) => v.t < 1);
            ouverture += ((vols.some((v) => v.ouvre) ? 1.9 : 0) - ouverture) * Math.min(1, dt * 9);
            livreur.couvercle.rotation.z = ouverture;
        },

        /** Lance la boucle ; « pas » reçoit le temps écoulé (0 : simple mise à jour de l'image). */
        lancer(pas) {
            avancer = pas;
            cadrer();
            monde.eclairer(CIELS[monde.heure] ? monde.heure : 'jour');
            avancer(0);
            dessiner();
            vue.observe(section);
            taille.observe(section);
            document.addEventListener('visibilitychange', relancer, monde.ecoute);
            toile.addEventListener('webglcontextlost', () => { cancelAnimationFrame(image); section.classList.remove('scene-prete'); }, monde.ecoute);
            section.classList.add('scene-prete');
        },

        arreter() {
            if (arrete) return;
            arrete = true;
            cancelAnimationFrame(image);
            fin.abort();
            vue.disconnect();
            taille.disconnect();
            scene.traverse((x) => { x.material?.map?.dispose(); x.material?.dispose?.(); if (x.geometry !== rondPlat && x.geometry !== dessousPlat) x.geometry?.dispose(); });
            rendu.dispose();
            rendu.forceContextLoss();
        },
    };

    const placerAstre = () => {
        const vueLargeur = 2 * (monde.distance + 14) * Math.tan(Math.PI / 12) * camera.aspect, h = CIELS[monde.heure]?.hauteur ?? 5;
        // Toujours vers le bord droit de l'écran, même quand la planète est décalée.
        astre.position.set(vueLargeur * ((camera.aspect < 1 ? .3 : .33) - decalage), R + (camera.aspect < 1 ? Math.min(4.2, h) : h), -14);
    };
    const cadrer = () => {
        monde.largeur = section.clientWidth; monde.hauteur = section.clientHeight;
        camera.aspect = monde.largeur / monde.hauteur;
        monde.distance = Math.max(recul, largeur / (.536 * camera.aspect));
        rendu.setPixelRatio(dpr);
        rendu.setSize(monde.largeur, monde.hauteur, false);
        // Le sommet de la planète se place sur le repère prévu dans la page.
        const repere = section.querySelector('[data-repere]').getBoundingClientRect(), bord = section.getBoundingClientRect();
        decalage = (repere.left - bord.left) / monde.largeur - .5;
        camera.setViewOffset(monde.largeur, monde.hauteur, -decalage * monde.largeur, monde.hauteur / 2 - (repere.top - bord.top), monde.largeur, monde.hauteur);
        placerAstre();
        monde.sale = true;
    };
    const dessiner = () => {
        const defile = Math.min(1, Math.max(0, -section.getBoundingClientRect().top / monde.hauteur));
        cam += (monde.souris - cam) * .06;
        camera.position.set(cam * 3, R + monde.distance * .2 + defile * 7, monde.distance - defile * 3);
        camera.lookAt(0, R + .9, 0);
        rendu.render(scene, camera);
    };
    const boucle = (t) => {
        if (!section.isConnected) { monde.arreter(); return; } // scène retirée de la page
        image = requestAnimationFrame(boucle);
        const dt = Math.max(0, Math.min(.05, (t - avant) / 1000 || .016)); // la 1re image peut être datée d'avant le lancement
        // Appareil trop lent : on allège (définition, puis ombres).
        lent += t - avant;
        if (++compte === 60) {
            if (lent / 60 > 36 && t > 4000) {
                if (dpr > 1) { dpr = Math.max(1, dpr - .5); cadrer(); } else soleil.castShadow = false;
            }
            lent = compte = 0;
        }
        avant = t;
        const immobile = calme || monde.fige;
        if (!immobile || monde.sale) {
            monde.sale = false;
            avancer(immobile ? 0 : dt);
            dessiner();
        }
    };
    const relancer = () => {
        cancelAnimationFrame(image);
        if (visible && !document.hidden) { avant = performance.now(); lent = compte = 0; image = requestAnimationFrame(boucle); }
    };
    const vue = new IntersectionObserver(([e]) => { visible = e.isIntersecting; relancer(); });
    const taille = new ResizeObserver(cadrer);

    return monde;
}
