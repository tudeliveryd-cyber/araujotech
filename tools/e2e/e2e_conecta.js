// Conecta Santa Rita (divisão da Guía): regras v22 das publicações (cpub), fotos (cfoto), perfil (cperfil),
// favoritos (cfav), denúncias (cden) e bloqueio (cblk). Mesmas contas do "Mi cuenta".
const L = require('./lib'); const P = 'araujotech-catalogos';
const { sec, check } = L;
(async () => {
  const ADM = ['admin@araujotechsistemas.com', 'AdminTeste#2026'];
  await L.signUp(...ADM); const admTok = (await L.signIn(...ADM)).idToken;
  const mk = async (e, verified) => { const u = await L.signUp(e, 'Senha#123'); if (verified) await L.verifyEmail(u.localId); const s = await L.signIn(e, 'Senha#123'); return { uid: u.localId, tok: s.idToken }; };
  const nv = await mk('naover@conecta.py', false), a = await mk('ana@conecta.py', true), b = await mk('beto@conecta.py', true), z = await mk('spam@conecta.py', true);
  const st = r => r.status;
  const D = (u, o) => L.fields(Object.assign({ u, c: 'cla', s: 'venda', t: 'Bicicleta aro 26', d: 'Bicicleta usada en buen estado, con casco.', wa: '595981000111', tv: false, z: 'Centro', pr: 'Gs. 500.000', x: { est: 'usado' }, nf: 0, until: '2026-12-30', at: '2026-12-05T10:00:00Z', up: '2026-12-05T10:00:00Z', st: 'pend', nm: 'Ana' }, o));
  const pa = 'cpub/' + a.uid + '_0';

  sec('A. Publicações (cpub)');
  check(st(await L.fsReq(P, 'PATCH', 'cpub/' + nv.uid + '_0', nv.tok, D(nv.uid))) === 403, 'e-mail não confirmado não publica');
  check(st(await L.fsReq(P, 'PATCH', pa, a.tok, D(a.uid, { st: 'ok' }))) === 403, 'publicação não nasce aprovada');
  check(st(await L.fsReq(P, 'PATCH', pa, a.tok, D(a.uid, { top: '2026-12-31' }))) === 403, 'quem publica não se dá destaque');
  check(st(await L.fsReq(P, 'PATCH', 'cpub/' + a.uid + '_30', a.tok, D(a.uid))) === 403, 'no máximo 30 publicações por pessoa (id 0 a 29)');
  check(st(await L.fsReq(P, 'PATCH', 'cpub/' + b.uid + '_0', a.tok, D(b.uid))) === 403, 'não publica no nome de outra pessoa');
  check(st(await L.fsReq(P, 'PATCH', pa, a.tok, D(a.uid, { c: 'xxx' }))) === 403, 'categoria fora da lista é recusada');
  check(st(await L.fsReq(P, 'PATCH', pa, a.tok, D(a.uid, { extra: 1 }))) === 403, 'campo desconhecido é recusado');
  check(st(await L.fsReq(P, 'PATCH', pa, a.tok, D(a.uid, { d: 'curta' }))) === 403, 'descrição muito curta é recusada');
  check(st(await L.fsReq(P, 'PATCH', pa, a.tok, D(a.uid))) === 200, 'conta confirmada publica (em revisão)');
  check(st(await L.fsReq(P, 'GET', pa, null)) === 403, 'em revisão não é pública');
  check(st(await L.fsReq(P, 'GET', pa, b.tok)) === 403, 'outra conta não lê a publicação em revisão');
  check(st(await L.fsReq(P, 'GET', pa, a.tok)) === 200, 'o autor lê a própria publicação');
  check(st(await L.fsReq(P, 'PATCH', pa, a.tok, D(a.uid, { st: 'ok' }))) === 403, 'o autor não se aprova');
  check(st(await L.fsReq(P, 'PATCH', pa + '?updateMask.fieldPaths=st', admTok, L.fields({ st: 'ok' }))) === 200, 'a Guía aprova');
  check(st(await L.fsReq(P, 'GET', pa, null)) === 200, 'aprovada fica pública');
  check(st(await L.fsReq(P, 'PATCH', pa + '?updateMask.fieldPaths=top', admTok, L.fields({ top: '2026-12-20' }))) === 200, 'a Guía dá destaque');
  check(st(await L.fsReq(P, 'PATCH', pa + '?updateMask.fieldPaths=until&updateMask.fieldPaths=up', a.tok, L.fields({ until: '2027-01-30', up: '2026-12-06T10:00:00Z' }))) === 200, 'renovar a data não precisa de nova aprovação');
  check((L.unfields((await L.fsReq(P, 'GET', pa, null)).json) || {}).st === 'ok', 'depois de renovar continua no ar');
  check(st(await L.fsReq(P, 'PATCH', pa + '?updateMask.fieldPaths=t', a.tok, L.fields({ t: 'Bicicleta aro 29' }))) === 403, 'mudar o texto sem voltar para revisão é recusado');
  check(st(await L.fsReq(P, 'PATCH', pa + '?updateMask.fieldPaths=t&updateMask.fieldPaths=st', a.tok, L.fields({ t: 'Bicicleta aro 29', st: 'pend' }))) === 200, 'editar volta para revisão');
  check(st(await L.fsReq(P, 'PATCH', pa + '?updateMask.fieldPaths=top', a.tok, L.fields({ top: '2027-12-31' }))) === 403, 'o autor não muda o destaque');
  check(st(await L.fsReq(P, 'PATCH', pa + '?updateMask.fieldPaths=st&updateMask.fieldPaths=up', a.tok, L.fields({ st: 'pau', up: '2026-12-07T10:00:00Z' }))) === 200, 'o autor pausa');
  check(st(await L.fsReq(P, 'PATCH', pa + '?updateMask.fieldPaths=st', a.tok, L.fields({ st: 'ok' }))) === 403, 'pausada não volta ao ar sem revisão');
  check(st(await L.fsReq(P, 'DELETE', pa, b.tok)) === 403, 'outra conta não apaga');

  sec('B. Fotos (cfoto)');
  const jpg = 'data:image/jpeg;base64,' + 'A'.repeat(1000);
  const pf = 'cfoto/' + a.uid + '_0';
  check(st(await L.fsReq(P, 'PATCH', 'cfoto/' + b.uid + '_0', a.tok, L.fields({ f: [jpg] }))) === 403, 'não envia foto na publicação de outra pessoa');
  check(st(await L.fsReq(P, 'PATCH', pf, a.tok, L.fields({ f: [jpg, jpg, jpg, jpg] }))) === 403, 'no máximo 3 fotos');
  check(st(await L.fsReq(P, 'PATCH', pf, a.tok, L.fields({ f: ['data:text/html;base64,AAAA'] }))) === 403, 'só imagem');
  check(st(await L.fsReq(P, 'PATCH', pf, a.tok, L.fields({ f: [jpg, jpg] }))) === 200, 'o autor envia até 3 fotos');
  check(st(await L.fsReq(P, 'GET', pf, null)) === 403, 'foto de publicação em revisão não é pública');
  await L.fsReq(P, 'PATCH', pa + '?updateMask.fieldPaths=st&updateMask.fieldPaths=nf', admTok, L.fields({ st: 'ok', nf: 2 }));
  check(st(await L.fsReq(P, 'GET', pf, null)) === 200, 'foto de publicação aprovada é pública');

  sec('C. Perfil, favoritos e denúncias');
  check(st(await L.fsReq(P, 'PATCH', 'cperfil/' + a.uid, a.tok, L.fields({ n: 'Ana', z: 'Centro', b: 'Vendo cosas', at: '2026-12-05' }))) === 200, 'o autor cria o perfil');
  check(st(await L.fsReq(P, 'PATCH', 'cperfil/' + a.uid, a.tok, L.fields({ n: 'Ana', email: 'x@y.z' }))) === 403, 'perfil não guarda e-mail nem campo desconhecido');
  check(st(await L.fsReq(P, 'PATCH', 'cperfil/' + a.uid, b.tok, L.fields({ n: 'Invadido' }))) === 403, 'outra conta não edita o perfil');
  check(st(await L.fsReq(P, 'GET', 'cperfil/' + a.uid, null)) === 200, 'perfil é público');
  check(st(await L.fsReq(P, 'PATCH', 'cfav/' + b.uid, b.tok, L.fields({ l: [a.uid + '_0'] }))) === 200, 'cada um guarda os favoritos');
  check(st(await L.fsReq(P, 'GET', 'cfav/' + b.uid, a.tok)) === 403, 'favoritos são privados');
  check(st(await L.fsReq(P, 'POST', 'cden', null, L.fields({ p: a.uid + '_0', m: 'golpe', x: 'Pide adelanto', at: '2026-12-05' }))) === 200, 'qualquer pessoa denuncia');
  check(st(await L.fsReq(P, 'POST', 'cden', null, L.fields({ p: a.uid + '_0', m: 'xxx' }))) === 403, 'motivo fora da lista é recusado');
  check(st(await L.fsReq(P, 'POST', 'cden', null, L.fields({ p: a.uid + '_0', m: 'spam', u: b.uid }))) === 403, 'denúncia anônima não se passa por outra conta');
  const ls = await L.fsReq(P, 'GET', 'cden', b.tok); check(st(ls) === 403, 'só a Guía lê as denúncias');
  check(st(await L.fsReq(P, 'GET', 'cden', admTok)) === 200, 'a Guía lê as denúncias');

  sec('D. Bloqueio (cblk)');
  check(st(await L.fsReq(P, 'PATCH', 'cblk/' + z.uid, z.tok, L.fields({ at: 'x' }))) === 403, 'ninguém se desbloqueia ou bloqueia sozinho');
  check(st(await L.fsReq(P, 'PATCH', 'cblk/' + z.uid, admTok, L.fields({ at: '2026-12-05', m: 'spam' }))) === 200, 'a Guía bloqueia');
  check(st(await L.fsReq(P, 'PATCH', 'cpub/' + z.uid + '_0', z.tok, D(z.uid))) === 403, 'conta bloqueada não publica');
  check(st(await L.fsReq(P, 'PATCH', 'cperfil/' + z.uid, z.tok, L.fields({ n: 'Spammer' }))) === 403, 'conta bloqueada não muda o perfil');
  check(st(await L.fsReq(P, 'GET', 'cblk/' + z.uid, z.tok)) === 200, 'a pessoa vê que está bloqueada');

  sec('E. Página /cuenta/conecta/: publicar com a conta da Guía');
  const C = await L.open(); const c = C.p;
  await c.goto('https://araujotechsistemas.com/cuenta/conecta/?c=emp'); await c.w(2500);
  check(await c.locator('#fau').count() === 1, 'pede para entrar (mesma conta da Guía)');
  await c.fill('#ae', 'ana@conecta.py'); await c.fill('#ap', 'Senha#123'); await c.click('#fau button[type=submit]'); await c.w(3500);
  check(await c.locator('#fcx').count() === 1, 'com ?c=emp já abre o formulário de Empleos');
  check(await c.$eval('#fc', e => e.value) === 'emp' && await c.locator('#x_area').count() === 1, 'campos próprios da vaga (área, tipo, salário)');
  if (process.env.CX_SHOT) { await c.selectOption('#fc', 'con'); await c.w(300); await c.screenshot({ path: process.env.CX_SHOT + '/form-conexoes.png', fullPage: true }); await c.selectOption('#fc', 'emp'); await c.w(300); }
  await c.fill('#ft', 'Cajera'); await c.fill('#fd', 'curto'); await c.fill('#fw', '0981 222 333'); await c.click('#fcx button[type=submit]'); await c.w(800);
  check(/al menos 10 letras/.test(await c.txt()), 'descrição curta: avisa e não envia');
  await c.fill('#fd', 'Supermercado busca cajera con experiencia, turno tarde.'); await c.selectOption('#x_tipo', 'part'); await c.fill('#x_sal', 'Gs. 2.700.000');
  await c.click('#fcx button[type=submit]'); await c.w(3000);
  check(/está en revisión/.test(await c.txt()), 'enviado: avisa que está em revisão');
  const d1 = L.unfields((await L.fsReq(P, 'GET', 'cpub/' + a.uid + '_1', 'owner')).json) || {};
  check(d1.st === 'pend' && d1.c === 'emp' && d1.s === 'vaga' && d1.wa === '595981222333' && d1.x && d1.x.tipo === 'part' && d1.tv === false && d1.nm === 'Ana', 'gravado em revisão, com o WhatsApp no formato certo e o número escondido por padrão');
  check(/En revisión/.test(await c.txt()), 'a lista mostra "En revisión"');
  check(/Clasificados · Vendo/.test(await c.txt()), 'a lista mostra categoria e tipo', (await c.txt('.cxr')));
  if (process.env.CX_SHOT) await c.screenshot({ path: process.env.CX_SHOT + '/minhas-publicacoes.png', fullPage: true });
  check(c.errs.length === 0, 'sem erros na página', c.errs.join(' | '));

  sec('F. Servidor: conecta_lib.php mostra só o aprovado e no prazo');
  await L.fsReq(P, 'PATCH', 'cpub/' + b.uid + '_0', 'owner', D(b.uid, { t: 'Vencida', until: '2020-01-01', st: 'ok' }));
  await L.fsReq(P, 'PATCH', 'cpub/' + b.uid + '_1', 'owner', D(b.uid, { t: 'Pendiente', st: 'pend' }));
  await L.fsReq(P, 'PATCH', 'cpub/' + a.uid + '_1?updateMask.fieldPaths=st', admTok, L.fields({ st: 'ok' }));
  const fs = require('fs'), os = require('os'), path = require('path'), cp = require('child_process');
  const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'cx-'));
  const php = code => cp.execFileSync('php', ['-r', code], { cwd: path.join(L.DIRS.site, 'sitio'), env: Object.assign({}, process.env, { TMPDIR: tmp, GUIA_FS_BASE: 'http://127.0.0.1:8080' }), timeout: 40000 }).toString();
  const out = JSON.parse(php("require 'prods_lib.php'; require 'guia_lib.php'; require 'conecta_lib.php'; echo json_encode(['l' => cx_pubs(), 'p' => cx_perfil('" + a.uid + "')]);"));
  const j1 = out.l.find(x => x.id === a.uid + '_1'), b0 = out.l.find(x => x.id === a.uid + '_0');
  check(j1 && j1.c === 'emp' && j1.x.tipo === 'part' && j1.u === a.uid, 'vaga aprovada sai no Conecta');
  check(b0 && b0.ph.length === 2 && /^\/sitio\/conecta\.php\?f=/.test(b0.ph[0]), 'fotos pelo servidor', JSON.stringify(b0 && b0.ph)); check(b0 && b0.top === 1 && out.l[0].id === b0.id, 'destaque da Guía vem primeiro');
  check(!out.l.some(x => x.t === 'Vencida' || x.t === 'Pendiente'), 'vencida e em revisão não saem');
  check(out.p && out.p.n === 'Ana' && out.p.z === 'Centro' && out.p.items.length === 2 && !JSON.stringify(out.p).includes('@'), 'perfil público com as publicações, sem e-mail');

  L.done();
})().catch(e => { console.error(e); process.exit(1); });
