/* ================= CORE : utilitaires, état partagé, logique commandes, routeur ================= */
const $=s=>document.querySelector(s);
const esc=s=>String(s??'').replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const fmt=n=>new Intl.NumberFormat('fr-FR').format(Math.round(n||0)).replace(/[  ]/g,' ')+' FCFA';
const num=n=>new Intl.NumberFormat('fr-FR').format(Math.round(n||0)).replace(/[  ]/g,' ');
const pad=n=>String(n).padStart(2,'0');
const hhmm=t=>{const d=new Date(t);return pad(d.getHours())+':'+pad(d.getMinutes())};
const dmy=t=>{const d=new Date(t);return pad(d.getDate())+'/'+pad(d.getMonth()+1)};
const dt=t=>dmy(t)+' '+hhmm(t);
const NOW=Date.now();const MIN=60000;
const IC={
home:'M3 11l9-8 9 8M5 10v10h14V10',orders:'M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01',plus:'M12 5v14M5 12h14',minus:'M5 12h14',
store:'M3 9l1-5h16l1 5M3 9a3 3 0 006 0 3 3 0 006 0 3 3 0 006 0M5 12v8h14v-8',box:'M21 8l-9-5-9 5v8l9 5 9-5zM3 8l9 5 9-5M12 13v8',
truck:'M1 6h13v10H1zM14 10h4l3 3v3h-7M5.5 19a1.5 1.5 0 100-3 1.5 1.5 0 000 3M17.5 19a1.5 1.5 0 100-3 1.5 1.5 0 000 3',
users:'M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8M23 21v-2a4 4 0 00-3-3.9M16 3.1a4 4 0 010 7.8',
user:'M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2M12 11a4 4 0 100-8 4 4 0 000 8',
wallet:'M3 7h16a2 2 0 012 2v10a2 2 0 01-2 2H3zM3 7V5a2 2 0 012-2h11v4M16 14h.01',
tag:'M20.6 13.4l-7.2 7.2a2 2 0 01-2.8 0L2 12V2h10l8.6 8.6a2 2 0 010 2.8zM7 7h.01',shield:'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z',
refresh:'M23 4v6h-6M1 20v-6h6M3.5 9a9 9 0 0114.9-3.4L23 10M1 14l4.6 4.4A9 9 0 0020.5 15',card:'M2 5h20v14H2zM2 10h20',
bell:'M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 01-3.4 0',pin:'M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 1118 0zM12 13a3 3 0 100-6 3 3 0 000 6',
msg:'M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z',
phone:'M22 16.9v3a2 2 0 01-2.2 2 19.8 19.8 0 01-8.6-3.1 19.5 19.5 0 01-6-6A19.8 19.8 0 012.1 4.2 2 2 0 014.1 2h3a2 2 0 012 1.7c.1 1 .4 1.9.7 2.8a2 2 0 01-.5 2.1L8.1 9.9a16 16 0 006 6l1.3-1.3a2 2 0 012.1-.4c.9.3 1.8.6 2.8.7a2 2 0 011.7 2z',
share:'M4 12v8h16v-8M16 6l-4-4-4 4M12 2v13',search:'M11 19a8 8 0 100-16 8 8 0 000 16zM21 21l-4.3-4.3',
heart:'M20.8 4.6a5.5 5.5 0 00-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 00-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 000-7.8z',
cart:'M9 22a1 1 0 100-2 1 1 0 000 2zM20 22a1 1 0 100-2 1 1 0 000 2zM1 1h4l2.7 13.4a2 2 0 002 1.6h9.7a2 2 0 002-1.6L23 6H6',
check:'M20 6L9 17l-5-5',x:'M18 6L6 18M6 6l12 12',clock:'M12 22a10 10 0 100-20 10 10 0 000 20zM12 6v6l4 2',
chr:'M9 18l6-6-6-6',chl:'M15 18l-6-6 6-6',menu:'M3 12h18M3 6h18M3 18h18',
sliders:'M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6',chart:'M18 20V10M12 20V4M6 20v-6',
link:'M10 13a5 5 0 007.5.5l3-3a5 5 0 00-7-7l-1.7 1.7M14 11a5 5 0 00-7.5-.5l-3 3a5 5 0 007 7l1.7-1.7',
star:'M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8-6.2-3.3-6.2 3.3L7 14.2 2 9.3l6.9-1z',send:'M22 2L11 13M22 2l-7 20-4-9-9-4z',
eye:'M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12zM12 15a3 3 0 100-6 3 3 0 000 6',edit:'M12 20h9M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z',
download:'M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3',
alert:'M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0zM12 9v4M12 17h.01',lock:'M5 11h14v10H5zM8 11V7a4 4 0 018 0v4',
layers:'M12 2l10 5-10 5L2 7zM2 17l10 5 10-5M2 12l10 5 10-5',nav:'M3 11l19-9-9 19-2-8z',gift:'M20 12v10H4V12M2 7h20v5H2zM12 22V7M12 7H7.5a2.5 2.5 0 010-5C11 2 12 7 12 7zM12 7h4.5a2.5 2.5 0 000-5C13 2 12 7 12 7z',
file:'M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8zM14 2v6h6M8 13h8M8 17h8',trash:'M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6',
}
;const ico=(n,c='')=>`<svg class="i ${c}" viewBox="0 0 24 24"><path d="${IC[n]||''}"/></svg>`;
/* ---- images : <img src> uniquement, masquées si le fichier est absent ---- */
const imgOnErr=`onerror="this.style.display='none';this.parentNode.classList.add('x')"`;
const pimg=(file,folder='plats',cls='')=>`<div class="ph ${cls}"><img src="images/${folder}/${file}.jpg" alt="" loading="lazy" ${imgOnErr}></div>`;
const logoImg=(slug)=>`<div class="lg"><img src="images/restaurants/${slug}-logo.png" alt="" onload="this.classList.add('ok');this.parentNode.classList.add('has')" ${imgOnErr}></div>`;

/* ---- accès données ---- */
const D=DATA;
const R=id=>D.restos.find(r=>r.id===id),P=id=>D.products.find(p=>p.id===id),C=id=>D.couriers.find(c=>c.id===id),Z=n=>D.zones.find(z=>z.name===n);
const O=id=>S.orders.find(o=>o.id===id);

/* ---- état ---- */
const S={route:'dash',params:{},device:'mobile',orders:[],cart:[],trackId:null,partner:1,courier:1,f:{oq:'',ost:'',orr:'',oday:'',cq:'',ccat:'',cfav:false,cat:1,gq:''},
  modal:null,drawer:null,navOpen:false,popup:false,notifs:[],audit:[],fav:[1,17],guest:true,cguAccepted:null,promo:'',payMethod:'mtn',
  delivery:{quartier:'Ourbouga',repere:'',adresse:'',phone:'',gps:false,name:''},settlements:[],syncLog:[],chat:{},chatOpen:'t1',
  zonesState:null,shareP:1,tab:{},refund:0,incidents:[],flowHint:null};
let _seq=1040;
const STATUS=[['recue','Commande reçue'],['attente','En attente de confirmation'],['confirmee','Commande confirmée'],['preparation','Préparation en cours'],['affectee','Livreur affecté'],['recuperee','Produits récupérés'],['livraison','Livraison en cours'],['terminee','Livraison terminée']];
const STL=Object.fromEntries(STATUS.concat([['annulee','Annulée']]));
const STC={recue:'',attente:'wa',confirmee:'',preparation:'ye',affectee:'',recuperee:'',livraison:'ye',terminee:'ok',annulee:'ko'};
const SUBL={attente:'En attente',acceptee:'Acceptée',preparation:'En préparation',prete:'Prête',recuperee:'Récupérée',refusee:'Refusée'};
const SUBC={attente:'wa',acceptee:'',preparation:'ye',prete:'ok',recuperee:'ok',refusee:'ko'};
const PAYL={attente:'En attente',reussi:'Réussi',echoue:'Échoué',rembourse:'Remboursé',livraison:'À la livraison'};
const PAYC={attente:'wa',reussi:'ok',echoue:'ko',rembourse:'gr',livraison:'ye'};
const METH={mtn:'MTN Mobile Money',moov:'Moov Money',feda:'FedaPay',kkia:'KKiaPay',cash:'Espèces à la livraison'};
const SERV=['Livraison de repas','Livraison de boissons','Livraison de produits de commerces','Courses alimentaires et achats en boutique','Récupération et livraison de colis','Livraison de documents','Courses personnelles et demandes spécifiques'];

function audit(txt,who='Super administrateur'){S.audit.unshift({t:Date.now(),who,txt})}
function notify(txt,chan='Site · WhatsApp'){S.notifs.unshift({t:Date.now(),txt,chan});const el=document.createElement('div');el.className='toast';el.innerHTML=`<div>${ico('bell')}</div><div><span class="ch">${esc(chan)}</span>${esc(txt)}</div>`;const tc=$('#toasts');while(tc.children.length>=3)tc.firstChild.remove();tc.appendChild(el);setTimeout(()=>el.remove(),4200)}
function info(txt){const el=document.createElement('div');el.className='toast';el.innerHTML=`<div>${ico('check')}</div><div>${esc(txt)}</div>`;const tc=$('#toasts');while(tc.children.length>=3)tc.firstChild.remove();tc.appendChild(el);setTimeout(()=>el.remove(),3200)}

/* ---- commandes ---- */
function calcFee(quartier,nPick){const z=Z(quartier)||{sup:0};return CFG.base+Math.max(0,nPick-1)*CFG.extraPickup+z.sup}
function newOrder(sp){
  const o={id:'FC-'+(++_seq),created:NOW-(sp.ago||0)*MIN,source:sp.source||'site',type:sp.type||SERV[0],client:sp.client,phone:sp.phone||'01 64 00 00 00',quartier:sp.quartier||'Ourbouga',repere:sp.repere||'',adresse:sp.adresse||'',
    items:[],subs:[],delivery:0,feeAdjust:0,service:CFG.service,discProd:sp.discProd||0,discDeliv:sp.discDeliv||0,promo:sp.promo||'',
    pay:{method:sp.method||'mtn',status:sp.payStatus||'reussi'},courierId:sp.courier||null,delivered:!!sp.delivered,inDelivery:!!sp.inDelivery,cancelled:false,reason:'',
    manual:!!sp.manual,pickup:sp.pickup||'',dest:sp.dest||'',desc:sp.desc||'',manualPrice:sp.price||0,pickedUp:!!sp.pickedUp,history:[],track:Math.random().toString(36).slice(2,8).toUpperCase(),fromCart:!!sp.fromCart};
  (sp.items||[]).forEach(([pid,q])=>{const p=P(pid);o.items.push({pid,r:p.r,name:p.name,qty:q,partner:p.partner,pub:p.pub})});
  const rids=[...new Set(o.items.map(i=>i.r))];
  rids.forEach(r=>o.subs.push({r,status:(sp.subs&&sp.subs[r])||'attente',prep:20,motif:''}));
  o.delivery=o.manual?0:calcFee(o.quartier,Math.max(1,rids.length));
  if(sp.delivered||sp.inDelivery)o.subs.forEach(s=>s.status='recuperee');
  if(sp.cancelled){o.cancelled=true;o.reason=sp.reason||''}
  o.status=derive(o);o.history.push({t:o.created,txt:'Commande reçue'});
  if(o.status!=='attente'&&o.status!=='recue')o.history.push({t:o.created+5*MIN,txt:STL[o.status]});
  if(o.pay.status==='reussi')o.history.push({t:o.created+MIN,txt:'Paiement confirmé par '+METH[o.pay.method]});
  if(sp.inDelivery||sp.delivered)o.courierOk=true;S.orders.unshift(o);return o}
function derive(o){
  if(o.cancelled)return'annulee';
  if(o.delivered)return'terminee';
  if(o.inDelivery)return'livraison';
  if(o.manual){if(o.pickedUp)return'recuperee';return o.courierId?'affectee':'confirmee'}
  const subs=o.subs.filter(s=>s.status!=='refusee');if(!subs.length)return'annulee';
  if(subs.every(s=>s.status==='recuperee'))return'recuperee';
  if(subs.some(s=>s.status==='attente'))return'attente';
  if(o.courierId)return'affectee';
  if(subs.some(s=>['preparation','prete','recuperee'].includes(s.status)))return'preparation';
  return'confirmee'}
function touch(o,hint){
  const prev=o.status;
  if(!o.cancelled&&!o.manual&&o.subs.every(s=>s.status==='refusee')){o.cancelled=true;o.reason='Tous les restaurants ont refusé la commande';if(o.pay.status==='reussi')o.pay.status='rembourse'}
  o.status=derive(o);
  if(o.status!==prev){o.history.push({t:Date.now(),txt:STL[o.status]});
    const msg={confirmee:'Votre commande est confirmée.',preparation:'Votre commande est en préparation.',affectee:'Un livreur a été affecté à votre commande.',recuperee:'Vos produits ont été récupérés.',livraison:'Votre livreur est en route.',terminee:'Livraison terminée. Bon appétit !',annulee:'Votre commande a été annulée.'}[o.status];
    if(msg)notify(`${o.id} — ${msg}`,'Client · Site, WhatsApp')}
  if(hint)o.history.push({t:Date.now(),txt:hint});
  S.trackId=S.trackId||o.id}
function totals(o){
  const prods=o.manual?o.manualPrice:o.items.reduce((s,i)=>s+i.pub*i.qty,0);
  const cost=o.items.reduce((s,i)=>s+i.partner*i.qty,0);
  const deliv=Math.max(0,o.delivery+o.feeAdjust-o.discDeliv);
  const total=prods-o.discProd+deliv+o.service;
  return{prods,cost,deliv,total,margin:o.manual?0:prods-cost-o.discProd,feeGross:o.delivery+o.feeAdjust,courierPay:Math.round((o.delivery+o.feeAdjust)*CFG.courierShare),
    payFee:Math.round(total*CFG.payFeePct/100)}}
const isPaid=o=>o.pay.status==='reussi'||(o.pay.method==='cash'&&o.delivered&&!o.cancelled);
const costOf=(o,r)=>o.items.filter(i=>i.r===r).reduce((s,i)=>s+i.partner*i.qty,0);
const subTotalPub=(o,r)=>o.items.filter(i=>i.r===r).reduce((s,i)=>s+i.pub*i.qty,0);
const today=o=>new Date(o.created).toDateString()===new Date(NOW).toDateString();

/* actions métier partagées par tous les espaces */
const ACT={
  accept(oid,r,prep){const o=O(oid),s=o.subs.find(x=>x.r===r);s.status='acceptee';s.prep=prep||s.prep;touch(o,`${R(r).name} a accepté (${s.prep} min de préparation)`);audit(`${R(r).name} accepte ${oid}`,R(r).name)},
  refuse(oid,r,motif){const o=O(oid),s=o.subs.find(x=>x.r===r);s.status='refusee';s.motif=motif;touch(o,`${R(r).name} a refusé : ${motif}`);notify(`${R(r).name} refuse ${oid} (${motif}) — FaiChap alerté`,'Admin · Site');audit(`${R(r).name} refuse ${oid} : ${motif}`,R(r).name)},
  prep(oid,r){const o=O(oid),s=o.subs.find(x=>x.r===r);s.status='preparation';touch(o,`${R(r).name} lance la préparation`)},
  ready(oid,r){const o=O(oid),s=o.subs.find(x=>x.r===r);s.status='prete';touch(o,`${R(r).name} : commande prête`);notify(`${R(r).name} : ${oid} est prête à être récupérée`,'Admin · Livreur')},
  assign(oid,cid){const o=O(oid);o.courierId=cid||null;o.courierOk=undefined;if(cid){touch(o,`Livreur affecté : ${C(cid).name}`);notify(`Nouvelle course ${oid} affectée à ${C(cid).name}`,'Livreur · Site, SMS');audit(`Affectation ${oid} → ${C(cid).name}`)}else touch(o,'Livreur retiré')},
  pick(oid,r){const o=O(oid);if(r==='manual'){o.pickedUp=true}else{const s=o.subs.find(x=>x.r===r);s.status='recuperee'}touch(o,r==='manual'?'Colis récupéré':`Produits récupérés chez ${R(r).name}`)},
  go(oid){const o=O(oid);o.inDelivery=true;touch(o,'Départ en livraison')},
  done(oid){const o=O(oid);o.delivered=true;o.inDelivery=false;if(o.pay.method==='cash')o.pay.status='reussi';touch(o,'Livraison confirmée par le livreur');audit(`${oid} livrée`,'Livreur')},
  cancel(oid,motif){const o=O(oid);o.cancelled=true;o.reason=motif;if(o.pay.status==='reussi')o.pay.status='rembourse';touch(o,`Annulée : ${motif}`);audit(`Annulation ${oid} : ${motif}`)},
  pay(oid){const o=O(oid);o.pay.status='reussi';o.history.push({t:Date.now(),txt:'Confirmation reçue du prestataire de paiement'});notify(`${oid} — paiement confirmé par ${METH[o.pay.method]}`,'Client · Admin')},
};

/* ---- journal de synchronisation avec l'ancien outil ---- */
function syncPush(o,status='ok',msg='Course créée dans l\'outil existant'){S.syncLog.unshift({t:Date.now(),id:'CRS-'+o.id.slice(3),oid:o.id,status,msg})}

/* ---- seed ---- */
function seed(){
  const mk=newOrder;
  mk({client:'Awa K.',quartier:'Ourbouga',items:[[1,2],[17,2]],ago:35,subs:{1:'prete',5:'preparation'},courier:1});
  mk({client:'Ibrahim S.',quartier:'Winkè',items:[[13,1],[16,1]],ago:20,method:'cash',payStatus:'livraison',subs:{4:'preparation'}});
  mk({client:'Nadège A.',quartier:'Kantaborifa',items:[[9,2],[24,1]],ago:8,method:'moov',subs:{3:'attente',7:'acceptee'}});
  mk({client:'Marius T.',quartier:'Bérécingou',items:[[5,3]],ago:3,method:'cash',payStatus:'livraison'});
  mk({client:'Clarisse D.',quartier:'Ourbouga',items:[[2,1],[19,1],[25,1]],ago:55,courier:2,inDelivery:true});
  mk({client:'Gaston H.',quartier:'Kantaborifa',items:[[10,2],[11,1]],ago:150,courier:3,delivered:true,method:'cash',payStatus:'livraison'});
  mk({client:'Fabrice O.',quartier:'Winkè',items:[[14,2],[16,2]],ago:230,courier:1,delivered:true,method:'moov'});
  mk({client:'Sandra P.',quartier:'Bérécingou',items:[[6,1],[7,1],[17,2]],ago:300,courier:3,delivered:true});
  mk({client:'Eric Y.',quartier:'Ourbouga',items:[[3,1]],ago:380,method:'mtn',cancelled:true,reason:'Client injoignable',payStatus:'rembourse',subs:{1:'acceptee'}});
  mk({client:'Mme Bio',phone:'01 65 00 00 21',manual:true,source:'WhatsApp',type:SERV[4],pickup:'Gare routière de Natitingou',dest:'Quartier Winkè, près du marché',desc:'Colis de 5 kg à récupérer au guichet',price:1500,ago:40,courier:3,payStatus:'livraison',method:'cash'});
  mk({client:'M. Adjovi',phone:'01 65 00 00 22',manual:true,source:'Téléphone',type:SERV[5],pickup:'Mairie de Natitingou',dest:'Quartier Bérécingou',desc:'Dossier administratif',price:1000,ago:260,courier:1,delivered:true,payStatus:'livraison',method:'cash'});
  S.orders.forEach(o=>{if(o.source!=='site'||o.manual)syncPush(o);else syncPush(o)});
  S.syncLog[2]={...S.syncLog[2],status:'doublon',msg:'Doublon évité (identifiant déjà présent)'};
  S.syncLog[4]={...S.syncLog[4],status:'echec',msg:'Délai dépassé — reprise automatique programmée'};
  S.settlements=[{id:1,r:1,amount:6000,mode:'Mobile Money',ref:'MM-77120331',t:NOW-26*3600*1000},{id:2,r:3,amount:4000,mode:'Espèces',ref:'REÇU-0041',t:NOW-30*3600*1000}];
  S.audit=[{t:NOW-90*MIN,who:'Aïcha D.',txt:'Course manuelle FC-1046 créée (WhatsApp)'},{t:NOW-200*MIN,who:'Super administrateur',txt:'Prix modifié : Chawarma poulet (partenaire 1 450 → 1 400)'},{t:NOW-26*3600*1000,who:'Mireille Z.',txt:'Règlement enregistré : Jojo Grill — 6 000 FCFA'}];
  S.priceHist={1:[{t:NOW-9*86400000,who:'Moses',partner:1450,pub:1500},{t:NOW-200*MIN,who:'Moses',partner:1400,pub:1500}]};
  S.chat={t1:{who:'Awa K. — Jojo Grill',msgs:[{me:false,txt:'Bonjour, le chawarma poulet est-il pimenté ?',t:NOW-50*MIN},{me:true,txt:'Bonjour ! Le piment est servi à part, vous pouvez en demander.',t:NOW-47*MIN}]},
    t2:{who:'Ibrahim S. — Ola Food',msgs:[{me:false,txt:'Pas de oignons dans le burger svp',t:NOW-18*MIN}]},t3:{who:'FaiChap (admin) — Jojo Grill',msgs:[{me:false,txt:'Poulet braisé indisponible aujourd\'hui, merci de le désactiver.',t:NOW-120*MIN},{me:true,txt:'C\'est fait, désactivé.',t:NOW-115*MIN}]}};
  S.trackId=S.orders[0].id;
}

/* ---- routeur ---- */
const ROUTES={};const NAV=[];
function reg(id,group,label,icon,fn,sub=''){ROUTES[id]={id,group,label,icon,fn,sub};}
function go(route,params={},keep=false){S.route=route;S.params=params;S.navOpen=false;S.popup=false;S.drawer=null;S.modal=null;S.reset=true;render();}
const A={};

/* ---- rendu ---- */
const GROUPS=[['admin','Administration'],['client','Espace client (aperçu)'],['partner','Espace partenaire (aperçu)'],['courier','Espace livreur (aperçu)'],['sys','Système & intégrations']];
function navHtml(){
  const pend=S.orders.filter(o=>o.status==='attente').length;
  return GROUPS.map(([g,l])=>`<h4>${l}</h4>`+Object.values(ROUTES).filter(r=>r.group===g).map(r=>`<a data-go="${r.id}" class="${S.route===r.id?'on':''}">${ico(r.icon)}<span>${r.label}</span>${r.id==='orders'&&pend?`<span class="cnt">${pend}</span>`:''}</a>`).join('')).join('')}
function shell(){
  const r=ROUTES[S.route];
  const grp=GROUPS.find(g=>g[0]===r.group)[1];
  return `<aside class="side ${S.navOpen?'open':''}"><div class="brand"><img src="${LOGO}" alt="FaiChap"></div><div class="env">Maquette interactive — données fictives, aucune connexion serveur</div><nav class="nav">${navHtml()}</nav></aside>
  <div class="scrim ${S.navOpen?'open':''}" data-a="nav"></div>
  <div class="main"><header class="top"><button class="iconbtn burger" data-a="nav">${ico('menu')}</button><div class="grow"><div class="xs mut b" style="letter-spacing:.1em;text-transform:uppercase">${grp}</div><h1>${r.label}</h1></div>
   <span class="pill y hide-m">${ico('lock')} Super administrateur</span>
   <div style="position:relative"><button class="iconbtn" data-a="pop">${ico('bell')}${S.notifs.length?'<span class="dot"></span>':''}</button>${S.popup?popHtml():''}</div></header>
   <main class="page">${r.fn()}</main></div>${S.drawer?drawerHtml():''}${S.modal?modalHtml():''}`}
function popHtml(){return `<div class="pop"><div class="row sp mb"><b>Notifications simulées</b><button class="btn s g" data-a="clearnotif">Vider</button></div>${S.notifs.length?S.notifs.slice(0,12).map(n=>`<div class="n"><span class="bd gr xs">${esc(n.chan)}</span> <span class="mut xs">${hhmm(n.t)}</span><div>${esc(n.txt)}</div></div>`).join(''):'<div class="empty sm">Aucune notification pour le moment. Faites avancer une commande pour en voir apparaître.</div>'}</div>`}
function render(){
  const act=document.activeElement,fid=act&&act.id,pos=act&&act.selectionStart;
  const pv=document.querySelector('.pv-screen'),pvT=pv?pv.scrollTop:0,wy=window.scrollY,dr=document.querySelector('.dr'),drT=dr?dr.scrollTop:0;
  $('#app').innerHTML=shell();
  if(S.reset){window.scrollTo(0,0);S.reset=false}else{window.scrollTo(0,wy);const p2=document.querySelector('.pv-screen');if(p2)p2.scrollTop=pvT;const d2=document.querySelector('.dr');if(d2)d2.scrollTop=drT}
  if(fid){const el=document.getElementById(fid);if(el){el.focus();try{el.setSelectionRange(pos,pos)}catch(e){}}}
}
/* ---- délégation d'événements ---- */
document.addEventListener('click',e=>{
  const g=e.target.closest('[data-go]');if(g){e.preventDefault();let p={};if(g.dataset.p)try{p=JSON.parse(g.dataset.p)}catch(_){}go(g.dataset.go,p);return}
  const a=e.target.closest('[data-a]');if(a){const fn=A[a.dataset.a];if(fn){e.preventDefault();fn(a,e)}return}
  if(e.target.classList&&e.target.classList.contains('ov')){S.drawer=null;S.modal=null;render()}
  if(S.popup&&!e.target.closest('.pop')){S.popup=false;render()}
});
document.addEventListener('input',e=>{const i=e.target.closest('[data-i]');if(i){const[k,k2]=i.dataset.i.split('.');if(k2)S[k][k2]=i.value;else S[k]=i.value;render()}});
document.addEventListener('change',e=>{const c=e.target.closest('[data-c]');if(c){const fn=A[c.dataset.c];if(fn)fn(c,e)}});
document.addEventListener('submit',e=>{const f=e.target.closest('[data-f]');if(f){e.preventDefault();const fn=A[f.dataset.f];if(fn)fn(f,e)}});
Object.assign(A,{
  nav(){S.navOpen=!S.navOpen;render()},pop(){S.popup=!S.popup;render()},clearnotif(){S.notifs=[];render()},
  close(){S.drawer=null;S.modal=null;render()},
  device(el){S.device=el.dataset.v;render()},
  order(el){S.drawer={type:'order',id:el.dataset.id};render()},
  modal(el){S.modal={type:el.dataset.m,id:el.dataset.id,x:el.dataset.x};render()},
  tab(el){S.tab[el.dataset.k]=el.dataset.v;render()},
});
const fd=f=>Object.fromEntries(new FormData(f).entries());
