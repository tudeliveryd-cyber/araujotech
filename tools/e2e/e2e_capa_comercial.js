// Empresa Capa de teste: o Painel Comercial bloqueia (a ficha e o banner do slider saem) e libera (voltam),
// e salvar a Guía na Central no meio do caminho não desfaz nada. Página real da Central, emulador do Firebase.
// As gravações do Comercial são as mesmas do torq-ai (lib/connectors/central.ts, setGuiaListing): on, cmOff e cmAt.
const L = require('./lib'); const P = 'araujotech-catalogos';
const { info, sec, check } = L;
(async () => {
  const ADM = ['admin@araujotechsistemas.com', 'AdminTeste#2026'];
  await L.signUp(...ADM);
  const doc = async () => L.unfields((await L.fsReq(P, 'GET', 'platform/sitio', 'owner')).json) || {};
  const put = async (d) => L.fsReq(P, 'PATCH', 'platform/sitio?updateMask.fieldPaths=gdir&updateMask.fieldPaths=gads', 'owner', L.fields({ gdir: d.gdir, gads: d.gads }));
  const T0 = '2026-12-03T12:00:00.000Z';
  await L.fsReq(P, 'PATCH', 'platform/sitio', 'owner', L.fields({
    gdir: [{ id: 'cap1', n: 'Empresa Teste Capa', g: 'food', pr: true, rc: true, po: true, on: true, wa: '0981000000' },
           { id: 'out1', n: 'Outro Negocio', g: 'food', pr: true, rc: true, on: true }],
    gads: [{ id: 'adcap', t: 'Empresa Teste Capa', s: 'Promo de teste', u: '', img: '', imgd: '', from: '', to: '', on: true, own: false },
           { id: 'adout', t: 'Outro Anunciante', s: '', u: '', img: '', imgd: '', from: '', to: '', on: true, own: false }],
  }));
  const A = await L.open({ w: 1366 }); const a = A.p;
  await a.goto('https://araujotechsistemas.com/admin/'); await a.w(2500);
  await a.fill('#lg_user', ADM[0]); await a.fill('#lg_pass', ADM[1]); await a.press('#lg_pass', 'Enter'); await a.w(5000);
  const openGuia = async () => { await a.evaluate(() => { ui.view = 'platform'; render(); }); await a.w(500); await a.act('gusite'); await a.w(2000); };
  const by = (l, id) => (l || []).find((x) => x.id === id) || {};

  sec('A. Comercial bloqueia a empresa Capa de teste');
  let d = await doc();
  by(d.gdir, 'cap1').on = false; by(d.gdir, 'cap1').cmOff = true; by(d.gdir, 'cap1').cmAt = T0;
  by(d.gads, 'adcap').on = false; by(d.gads, 'adcap').cmOff = true; by(d.gads, 'adcap').cmAt = T0;
  check((await put(d)).status === 200, 'gravação do bloqueio aceita');
  await openGuia();
  const st = await a.evaluate(() => ({ ad: ui.gu.ads.map((x) => [x.id, x.on, !!x.cmOff]), dir: (ui.gu.dir || []).map((x) => [x.id, x.on !== false]) }));
  info(JSON.stringify(st));
  check(st.ad.some(([i, on, cm]) => i === 'adcap' && on === false && cm), 'a Central mostra o banner da Capa desligado pelo Comercial');

  sec('B. Alguém salva a Guía na Central com o cliente bloqueado');
  await a.evaluate(() => { ui.gu.soc = ui.gu.soc || {}; ui.gu.soc.fb = 'facebook.com/teste-capa'; }); await a.act('gusave'); await a.w(2500);
  d = await doc();
  info(JSON.stringify({ cap: by(d.gdir, 'cap1'), adcap: by(d.gads, 'adcap'), adout: by(d.gads, 'adout') }));
  check(by(d.gads, 'adcap').on === false && by(d.gads, 'adcap').cmOff === true && !!by(d.gads, 'adcap').cmAt, 'o banner continua fora e com a marca do Comercial depois de salvar');
  check(by(d.gdir, 'cap1').on === false && by(d.gdir, 'cap1').cmOff === true, 'a ficha continua fora da Guía');
  check(by(d.gdir, 'cap1').po === true && by(d.gdir, 'cap1').rc === true, 'o plano Capa e o destaque da ficha ficam guardados');
  check(by(d.gads, 'adout').on === true && !by(d.gads, 'adout').cmOff && by(d.gdir, 'out1').on !== false, 'o banner e a ficha de outro negócio não mudam');

  sec('C. Comercial libera e a Central salva de novo');
  const T1 = '2026-12-03T12:10:00.000Z';
  d = await doc();
  by(d.gdir, 'cap1').on = true; by(d.gdir, 'cap1').cmOff = false; by(d.gdir, 'cap1').cmAt = T1;
  by(d.gads, 'adcap').on = true; by(d.gads, 'adcap').cmOff = false; by(d.gads, 'adcap').cmAt = T1;
  check((await put(d)).status === 200, 'gravação da liberação aceita');
  // a Central ainda aberta com a cópia antiga (banner desligado) salva sem recarregar: a liberação vale (é mais nova)
  await a.evaluate(() => { ui.gu.soc.fb = 'facebook.com/teste-capa-2'; }); await a.act('gusave'); await a.w(2500);
  d = await doc();
  info(JSON.stringify({ cap: by(d.gdir, 'cap1'), adcap: by(d.gads, 'adcap') }));
  check(by(d.gads, 'adcap').on === true && !by(d.gads, 'adcap').cmOff, 'o banner da Capa volta ao slider e fica');
  check(by(d.gdir, 'cap1').on === true && by(d.gdir, 'cap1').po === true && by(d.gdir, 'cap1').rc === true, 'a ficha volta com Capa e destaque');
  await a.reload(); await a.w(4000); await openGuia();
  check(await a.evaluate(() => ui.gu.ads.some((x) => x.id === 'adcap' && x.on !== false)), 'a Central mostra o banner ligado de novo (página recarregada)');
  check(!a.errs.length, 'sem erros na página', a.errs.join(' | '));
  await L.done();
})().catch((e) => { console.error(e); process.exit(1); });
