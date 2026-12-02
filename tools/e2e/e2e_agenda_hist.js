// Agenda: excluir com confirmação sem perder o histórico, desfazer pelo histórico de alterações,
// atendimentos extras (sem horário marcado) e relatórios — com dois aparelhos na mesma nuvem (dono no celular, profissional no computador).
const L = require('./lib'); const P = 'araujotech-catalogos';
const { ok, bad, info, sec, check } = L;
const step = async (name, fn, pg) => { try { await fn(); } catch (e) { let d = ''; try { if (pg) d = ' | tela: ' + (await pg.txt()).slice(0, 400) + ' | erros: ' + pg.errs.join(';'); } catch (x) {} bad(name + ': exceção ' + String(e.message).split('\n')[0].slice(0, 200) + d); } };
const AG = 'histo', HOST = 'https://' + AG + '.araujotechsistemas.com';
const NOW = (() => { const t = new Date(); t.setUTCHours(13, 0, 0, 0); return t; })(); // 10:00 no Paraguai
const pad = n => String(n).padStart(2, '0');
const TODAY = NOW.getFullYear() + '-' + pad(NOW.getMonth() + 1) + '-' + pad(NOW.getDate()); // TZ=America/Asuncion (run.sh)
const H = { 0: null, 1: ['08:00', '20:00'], 2: ['08:00', '20:00'], 3: ['08:00', '20:00'], 4: ['08:00', '20:00'], 5: ['08:00', '20:00'], 6: ['08:00', '20:00'] };
const STATE = {
  v: 2, welcomeSeen: true, sample: false, closings: {}, sales: [], expenses: [], log: [],
  cfg: { name: 'Salón Histórico', lang: 'es', open: '08:00', close: '20:00', step: 30, brand: '#8a2d49', photos: [], ownerEmails: [], loyalty: { on: false, every: 10, reward: '' } },
  users: [{ id: 'u1', name: 'Dueña Test', role: 'owner', pin: '1234' }],
  pros: [{ id: 'p1', name: 'Laura Pro', color: '#b5476b', commission: 40, hours: H, active: true }, { id: 'p2', name: 'Diego Pro', color: '#3f7fb5', commission: 40, hours: H, active: true }],
  services: [{ id: 's1', name: 'Corte', cat: 'Cortes', dur: 30, price: 50000 }, { id: 's2', name: 'Barba', cat: 'Barba', dur: 30, price: 30000 }, { id: 's3', name: 'Color', cat: 'Color', dur: 60, price: 150000 }],
  products: [{ id: 'pr1', name: 'Gel', price: 20000, cost: 8000, stock: 10, min: 1 }],
  clients: [{ id: 'c1', name: 'Ana Agenda', phone: '0981111111', created: TODAY }, { id: 'c2', name: 'Bruno Agenda', phone: '0981222222', created: TODAY }, { id: 'c3', name: 'Carla Pago', phone: '0981333333', created: TODAY }],
  appts: [
    { id: 'a1', clientId: 'c1', proId: 'p1', serviceIds: ['s1'], date: TODAY, start: '11:00', dur: 30, price: 50000, deposit: 0, status: 'confirmed', notes: '', paid: null },
    { id: 'a2', clientId: 'c2', proId: 'p2', serviceIds: ['s2'], date: TODAY, start: '12:00', dur: 30, price: 30000, deposit: 0, status: 'pending', notes: '', paid: null },
    { id: 'a3', clientId: 'c3', proId: 'p2', serviceIds: ['s3'], date: TODAY, start: '08:30', dur: 60, price: 150000, deposit: 0, status: 'done', notes: '', paid: { method: 'cash', amount: 150000, discount: 0, at: TODAY, time: '09:30', items: [], by: 'u1' } }
  ]
};
const state = async () => { const r = await L.fsReq(P, 'GET', 'agendas/' + AG + '/state/main', 'owner'); return JSON.parse(L.unfields(r.json).json); };
const appt = (S, id) => S.appts.find(a => a.id === id);

(async () => {
  const OWN = [AG + '@araujotechsistemas.com', 'DuenaHist#2026'], PRO = ['diego.histo@araujotechsistemas.com', 'DiegoHist#2026'];
  const o = await L.signUp(...OWN), d = await L.signUp(...PRO);
  await L.fsReq(P, 'PATCH', 'agendaUsers/' + o.localId, 'owner', L.fields({ ag: AG, role: 'owner', email: OWN[0], name: 'Dueña Test', mc: false }));
  await L.fsReq(P, 'PATCH', 'agendaUsers/' + d.localId, 'owner', L.fields({ ag: AG, role: 'pro', proId: 'p2', email: PRO[0], name: 'Diego Pro', mc: false }));
  await L.fsReq(P, 'PATCH', 'licencias/' + AG, 'owner', L.fields({ status: 'activo', sys: 'agenda', plan: 'premium' }));
  await L.fsReq(P, 'PATCH', 'agendas/' + AG + '/state/main', 'owner', L.fields({ json: JSON.stringify(STATE), at: NOW.toISOString() }));

  const login = async (pg, user, pass) => {
    await pg.clock.setFixedTime(NOW);
    await pg.goto(HOST + '/agenda/gestion.html'); await pg.w(2500);
    await pg.fill('#au-email', user); await pg.fill('#au-pass', pass); await pg.click('[data-act=authLogin]'); await pg.w(4000);
  };
  const noToast = pg => pg.evaluate(() => document.querySelectorAll('.toast').forEach(x => x.remove()));
  const goV = async (pg, v) => { await noToast(pg); if (!(await pg.locator('[data-act=go][data-v=' + v + ']:visible').count())) await pg.act('go', '[data-v=more]'); await pg.act('go', '[data-v=' + v + ']'); };
  const openA = async (pg, id) => { await noToast(pg); await pg.locator('[data-act=openAppt][data-id="' + id + '"]:visible').first().click(); await pg.w(); };
  const inAgenda = async (pg, id) => pg.locator('#main [data-act=openAppt][data-id="' + id + '"]:visible').count();

  const A = await L.open({ w: 390 }); const a = A.p; // dona no celular
  const B = await L.open({ w: 1366 }); const b = B.p; // profissional Diego no computador

  sec('A. Entrar nos dois aparelhos');
  await step('login', async () => {
    await login(a, AG, OWN[1]); await login(b, 'diego.histo', PRO[1]);
    check(await a.locator('[data-act=go]:visible').count() > 0, 'dona entrou no celular', (await a.txt()).slice(0, 160));
    check(await b.locator('[data-act=go]:visible').count() > 0, 'profissional entrou no computador', (await b.txt()).slice(0, 160));
    await goV(a, 'agenda'); await a.act('agMode', '[data-m=list]'); await goV(b, 'agenda'); await b.act('agMode', '[data-m=list]');
    check(await inAgenda(a, 'a1') && await inAgenda(a, 'a2'), 'agenda da dona mostra os horários do dia');
  }, a);

  sec('B. Excluir com confirmação, sem apagar de verdade');
  await step('excluir', async () => {
    await openA(a, 'a2'); await a.act('delAppt');
    check(await a.locator('#askYes:visible').count() === 1 && /sale de la agenda/i.test(await a.txt('.modal')), 'excluir pede confirmação', await a.txt('.modal'));
    await a.click('[data-act=closeM]'); await a.w(1500);
    check(!appt(await state(), 'a2').del, 'cancelar a confirmação não exclui nada');
    await openA(a, 'a2'); await a.act('delAppt'); await a.click('#askYes'); await a.w(3500);
    const S = await state(); const x = appt(S, 'a2');
    check(x && x.del && x.del.by === 'Dueña Test', 'nuvem: horário continua guardado, marcado como excluído e por quem', JSON.stringify(x && x.del));
    check(S.log.some(e => e.k === 'delete' && e.a === 'a2' && e.b && !e.b.del), 'nuvem: exclusão registrada no histórico com a versão anterior');
    check(!(await inAgenda(a, 'a2')), 'sai da agenda da dona');
    await b.w(1500); check(!(await inAgenda(b, 'a2')), 'sai também da agenda do profissional (outro aparelho)');
    const pub = JSON.parse(L.unfields((await L.fsReq(P, 'GET', 'agendaPub/' + AG, null)).json).json);
    check(!pub.busy.some(z => z.s === '12:00' && z.p === 'p2'), 'página de reservas: o horário excluído volta a ficar livre', JSON.stringify(pub.busy));
  }, a);

  sec('C. Restaurar no outro aparelho (Histórico → Excluídos)');
  await step('restaurar', async () => {
    await noToast(b); await b.act('hist'); await b.act('histTab', '[data-t=del]');
    check(/Bruno Agenda/.test(await b.txt('.modal')), 'profissional vê o próprio horário em Excluídos', await b.txt('.modal'));
    await b.locator('.modal [data-act=restoreAppt][data-id=a2]').click(); await b.w(3500);
    check(!appt(await state(), 'a2').del, 'nuvem: horário restaurado');
    await a.w(1000); check(await inAgenda(a, 'a2') > 0, 'volta a aparecer na agenda da dona');
    const S = await state(); check(S.log.some(e => e.k === 'restore' && e.a === 'a2' && e.by === 'Diego Pro'), 'restauração registrada com o nome de quem fez');
  }, b);

  sec('D. Alteração por engano e desfazer pelo histórico');
  await step('desfazer', async () => {
    await openA(a, 'a1'); await a.fill('#f-price', '99000'); await a.fill('#f-notes', 'Precio equivocado'); await a.click('#f-save'); await a.w(3000);
    check(appt(await state(), 'a1').price === 99000, 'nuvem: alteração salva');
    await openA(a, 'a1'); await noToast(a); await a.act('apptHist');
    const t = await a.txt('.modal'); check(/Editó el turno/.test(t) && /99\.000/.test(t) && /Precio equivocado/.test(t), 'histórico do horário mostra o antes e o depois', t.slice(0, 300));
    await a.locator('.modal [data-act=undoLog]').first().click(); await a.w(3000);
    const x = appt(await state(), 'a1'); check(x.price === 50000 && x.notes === '', 'Desfazer devolve os dados anteriores (nuvem)', JSON.stringify([x.price, x.notes]));
  }, a);

  sec('E. Dois aparelhos alterando ao mesmo tempo');
  await step('simultâneo', async () => {
    await openA(a, 'a1'); await a.fill('#f-notes', 'Nota da dona');
    await openA(b, 'a2'); await b.fill('#f-notes', 'Nota do Diego');
    await Promise.all([a.click('#f-save'), b.click('#f-save')]); await a.w(5000);
    const S = await state();
    check(appt(S, 'a1').notes === 'Nota da dona' && appt(S, 'a2').notes === 'Nota do Diego', 'as duas alterações ficam (uma não apaga a outra)', JSON.stringify([appt(S, 'a1').notes, appt(S, 'a2').notes]));
    check(S.log.some(e => e.a === 'a1' && e.f && e.f.notes === 'Nota da dona') && S.log.some(e => e.a === 'a2' && e.f && e.f.notes === 'Nota do Diego'), 'as duas ficam no histórico');
  }, a);

  sec('F. Atendimento extra (cliente chegou sem horário)');
  let exId = '';
  await step('extra', async () => {
    await noToast(b); await b.act('newExtra');
    check(/Registrar atención extra/.test(await b.txt('.modal')) && await b.locator('#f-status').count() === 0, 'profissional abre o formulário de atendimento extra');
    check(await b.locator('#f-pro').isDisabled(), 'profissional fica como responsável (não escolhe outro)');
    await b.selectOption('#f-client', '__new'); await b.fill('#f-cname', 'Walter Sin Turno'); await b.fill('#f-cphone', '0981 777 888');
    await b.locator('#f-svcs input[value=s1]').check(); await b.fill('#f-time', '09:40'); await b.fill('#f-notes', 'Llegó sin turno');
    await b.click('#f-save'); await b.w(800);
    check(/Cobrar/.test(await b.txt('.modal')), 'com valor, abre a cobrança logo em seguida');
    await b.click('#k-ok'); await b.w(3500); await b.click('[data-act=closeM]');
    const S = await state(); const x = S.appts.find(z => z.extra); exId = x && x.id;
    check(x && x.status === 'done' && x.proId === 'p2' && x.start === '09:40' && x.notes === 'Llegó sin turno' && x.paid && x.paid.amount === 50000, 'nuvem: extra gravado com cliente, serviço, profissional, data/hora, valor e observação', JSON.stringify(x));
    check(S.clients.some(c => c.name === 'Walter Sin Turno'), 'cliente novo cadastrado junto');
    check(S.log.some(e => e.k === 'extra' && e.a === exId && e.by === 'Diego Pro') && S.log.some(e => e.k === 'pay' && e.a === exId), 'histórico: extra e pagamento registrados');
    await a.w(1000); await goV(a, 'agenda'); check(await a.locator('#main .tag.ex:visible').count() > 0, 'extra aparece na agenda da dona com a etiqueta Extra');
  }, b);

  sec('G. Relatórios e caixa');
  let cashTxt = '';
  await step('relatórios', async () => {
    await goV(a, 'reports'); await a.act('period', '[data-p=today]');
    const t = await a.txt('#main'), k = (await a.locator('#main .kpis').nth(1).innerText()).replace(/\s+/g, ' ');
    // no dia: a1 e a2 (agendados, não atendidos), a3 (agendado, atendido) e o extra → 4 no total, 3 agendados, 1 extra, 2 concluídos
    check(/TOTAL DE ATENCIONES 4 3 agendados · 1 extras/i.test(k) && /AGENDADOS 3 1 concluidos/i.test(k) && /EXTRAS 1/i.test(k) && /CONCLUIDOS 2/i.test(k), 'relatório do dia: total 4, agendados 3, extras 1, concluídos 2', k);
    check(/Walter Sin Turno/.test(t) && /Carla Pago/.test(t) && !/Ana Agenda/.test(t.split(/Historial de servicios realizados/i)[1] || ''), 'histórico de serviços realizados lista só os concluídos (agendado e extra)', t.slice(-400));
    check(/ATENCIONES \/ 2/i.test(t) && /FACTURACIÓN \/ ₲ 200\.000/i.test(t), 'faturamento e atendimentos somam o extra cobrado', t.slice(0, 300));
    await goV(a, 'cash'); cashTxt = (await a.txt('#main .kpis'));
    check(/₲ 200\.000/.test(cashTxt), 'caixa do dia inclui o extra', cashTxt);
  }, a);

  sec('H. Excluir um atendimento já realizado não some do histórico');
  await step('realizado', async () => {
    await goV(a, 'agenda'); await openA(a, 'a3'); await a.act('delAppt');
    check(/sigue en la caja/i.test(await a.txt('.modal')), 'aviso: continua no caixa, relatórios e histórico do cliente'); await a.click('#askYes'); await a.w(3500);
    check(!(await inAgenda(a, 'a3')), 'sai da agenda');
    await goV(a, 'cash'); check((await a.txt('#main .kpis')) === cashTxt, 'caixa não muda', await a.txt('#main .kpis'));
    await goV(a, 'reports'); await a.act('period', '[data-p=today]'); const t = await a.txt('#main');
    check(/Carla Pago/.test(t) && /Eliminado de la agenda/.test(t) && /CONCLUIDOS \/ 2/i.test(t), 'relatórios: continua concluído e no histórico, marcado como excluído da agenda', t.slice(-300));
    await goV(a, 'clients'); await a.locator('[data-act=openClient]', { hasText: 'Carla Pago' }).first().click(); await a.w();
    check(/Color/.test(await a.txt('.modal')), 'histórico da cliente continua com o serviço'); await a.click('[data-act=closeM]');
  }, a);

  sec('I. Desfazer uma cobrança devolve o estoque');
  await step('estoque', async () => {
    await goV(a, 'agenda'); await openA(a, 'a1'); await noToast(a); await a.click('.modal [data-act=checkout]'); await a.w();
    await a.selectOption('#pp-sel', 'pr1'); await a.click('#pp-add'); await a.click('#k-ok'); await a.w(2500);
    let S = await state(); check(S.products[0].stock === 9 && appt(S, 'a1').paid, 'cobrança com produto baixa o estoque');
    await a.click('[data-act=closeM]'); await a.act('hist');
    await a.locator('.modal .li', { hasText: 'Registró el pago' }).first().locator('[data-act=undoLog]').click(); await a.w(3000);
    S = await state(); check(S.products[0].stock === 10 && !appt(S, 'a1').paid && appt(S, 'a1').status === 'confirmed', 'desfazer a cobrança devolve o produto ao estoque e o horário fica por cobrar', JSON.stringify([S.products[0].stock, appt(S, 'a1').status]));
  }, a);

  check(!a.errs.length && !b.errs.length, 'sem erros de JavaScript nos dois aparelhos', a.errs.concat(b.errs).join(' | '));
  L.done();
})();
