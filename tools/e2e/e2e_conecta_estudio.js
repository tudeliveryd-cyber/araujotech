// Central > Conecta Santa Rita > estúdio de divulgação (08/12): criar arte e/ou texto (6 categorias, PT/ES, 3 formatos, 3 modelos),
// textos prontos, modelos reutilizáveis e biblioteca (salvar, abrir, editar, duplicar, baixar, copiar, apagar) gravada em platform/cxm_*.
const L = require('./lib'); const P = 'araujotech-catalogos';
const { sec, check, info } = L; const fs = require('fs'), path = require('path'), zlib = require('zlib');
const OUT = process.env.SHOTS || '/tmp/cxs-shots'; fs.mkdirSync(OUT, { recursive: true });
const pngSize = b => ({ w: b.readUInt32BE(16), h: b.readUInt32BE(20) });
(async () => {
  const ADM = ['admin@araujotechsistemas.com', 'AdminTeste#2026']; const au = await L.signUp(...ADM);
  const A = await L.open({ w: 1366, central: true }); const a = A.p;
  await A.ctx.grantPermissions(['clipboard-read', 'clipboard-write'], { origin: 'https://araujotechsistemas.com' });
  await a.route('**/sitio/guia_stats.php', r => r.fulfill({ contentType: 'application/json', body: JSON.stringify({ ok: true, v: 1, x: {}, xd: {} }) }));
  await a.goto('https://araujotechsistemas.com/admin/'); await a.w(2500);
  await a.fill('#lg_user', ADM[0]); await a.fill('#lg_pass', ADM[1]); await a.press('#lg_pass', 'Enter'); await a.w(5000);
  const list = async () => { const r = await fetch('http://127.0.0.1:8080/v1/projects/' + P + '/databases/(default)/documents:runQuery', { method: 'POST', headers: { 'content-type': 'application/json', authorization: 'Bearer owner' }, body: JSON.stringify({ structuredQuery: { from: [{ collectionId: 'platform' }], where: { fieldFilter: { field: { fieldPath: 'k' }, op: 'EQUAL', value: { stringValue: 'cxm' } } } } }) }); const j = await r.json(); return j.filter(x => x.document).map(x => Object.assign({ id: x.document.name.split('/').pop() }, L.unfields(x.document))); };
  const dl = async act => { const [d] = await Promise.all([a.waitForEvent('download', { timeout: 15000 }), a.click('[data-act="' + act + '"]:visible')]); const f = path.join(OUT, d.suggestedFilename()); await d.saveAs(f); return { name: d.suggestedFilename(), buf: fs.readFileSync(f) }; };
  const cvInfo = () => a.evaluate(() => { const c = document.getElementById('cxs_cv'); if (!c) return null; const d = c.getContext('2d').getImageData(0, 0, c.width, c.height).data; let n = 0; for (let i = 0; i < d.length; i += 4 * 97) if (d[i] + d[i + 1] + d[i + 2] < 700) n++; return { w: c.width, h: c.height, ink: n }; });
  const fill = async (k, v) => { await a.set('#cxsf_' + k, v); };

  sec('A. Entrada Conecta Santa Rita com sub-abas, sem mexer no que existia');
  await a.evaluate(() => { ui.cgv = 'cx'; render(); }); await a.w(1500);
  const nav = await a.evaluate(() => [...document.querySelectorAll('.cxs-nav button')].map(b => b.dataset.k));
  check(JSON.stringify(nav) === JSON.stringify(['pub', 'new', 'mdl', 'txt', 'lib']), 'aba Conecta tem Publicações, Criar, Modelos, Textos prontos e Biblioteca', nav.join(','));
  check(await a.evaluate(() => !!document.querySelector('[data-act="cxr"]') && !!document.querySelector('[data-act="cxed"]') && !!document.querySelector('[data-act="cxfly"]')), 'Publicações continua igual (atualizar, editar vagas/avisos/agenda, flyer)');

  sec('B. Criar: vaga de emprego (arte e texto)');
  await a.act('cxsv', '[data-k="new"]'); await a.w(800);
  check(await a.locator('.cxs-cat').count() === 6, '6 categorias: vagas, procuro emprego, imóveis, serviços, cursos, comunicados');
  check(await a.evaluate(() => !!document.querySelector('.cxs-hero img[src="/img/conecta/empleos-logo.jpg"]')), 'logo oficial no topo da área');
  await a.evaluate(() => document.querySelector('[data-act="cxsdl"]').click()); await a.w(400);
  check(await a.evaluate(() => /Cargo|Puesto/.test(document.getElementById('toastRoot').innerText)), 'baixar sem os obrigatórios avisa quais faltam (não gera arte incompleta)');
  check((await a.evaluate(() => document.getElementById('cxs_tx').value)).indexOf('[') < 0, 'texto não mostra marcadores de campo vazio');
  await fill('cargo', 'Cajero/a'); await fill('empresa', 'Super Teste'); await fill('local', 'Centro'); await fill('jornada', 'Lun. a sáb., 7 a 16 h'); await fill('vagas', '2');
  await fill('req', 'Secundaria completa\nExperiencia en atención'); await fill('ben', 'IPS'); await fill('contato', '0981 000 000'); await a.w(900);
  let ci = await cvInfo(); check(ci && ci.w === 1080 && ci.h === 1350 && ci.ink > 200, 'prévia desenhada em 1080x1350 (feed vertical)', JSON.stringify(ci));
  let tx = await a.evaluate(() => document.getElementById('cxs_tx').value);
  check(/OFERTA DE EMPLEO|VAGA DE EMPREGO/.test(tx) && tx.includes('Cajero/a') && tx.includes('0981 000 000') && tx.includes('guiadesantarita.com/empleos') && tx.includes('• Secundaria completa'), 'texto pronto gerado com os dados e o link do grupo');
  await a.act('cxsml', '[data-k="es"]'); await a.w(700);
  tx = await a.evaluate(() => document.getElementById('cxs_tx').value);
  check(tx.includes('OFERTA DE EMPLEO') && tx.includes('Postulate') && tx.includes('#EmpleosSantaRita'), 'idioma ES: texto em espanhol');
  await a.act('cxsml', '[data-k="pt"]'); await a.w(700);
  tx = await a.evaluate(() => document.getElementById('cxs_tx').value);
  check(tx.includes('VAGA DE EMPREGO') && tx.includes('Candidate-se') && tx.includes('2 vagas'), 'idioma PT: texto em português');
  for (const [f, w, h] of [['sq', 1080, 1080], ['st', 1080, 1920], ['fd', 1080, 1350]]) { await a.act('cxsfmt', '[data-k="' + f + '"]'); await a.w(900); ci = await cvInfo(); check(ci && ci.w === w && ci.h === h, 'formato ' + f + ' = ' + w + 'x' + h, JSON.stringify(ci)); }
  // edição do texto à mão é respeitada
  await a.set('#cxs_tx', tx + '\nLinha extra da equipe'); await fill('salario', 'A convenir'); await a.w(500);
  check((await a.evaluate(() => document.getElementById('cxs_tx').value)).includes('Linha extra da equipe') && await a.evaluate(() => !document.getElementById('cxs_txed').hidden), 'texto editado à mão não é sobrescrito; aviso aparece');
  await a.act('cxsregen'); await a.w(400);
  check(!(await a.evaluate(() => document.getElementById('cxs_tx').value)).includes('Linha extra') && (await a.evaluate(() => document.getElementById('cxs_tx').value)).includes('A convenir'), '"Gerar de novo" refaz com os dados');
  await a.act('cxscopy'); await a.w(300);
  check((await a.evaluate(() => navigator.clipboard.readText())).includes('Cajero/a'), 'copiar texto vai para a área de transferência');
  await a.act('cxswa'); check(await a.evaluate(() => window.__opened.some(u => u.startsWith('https://wa.me/?text=') && decodeURIComponent(u).includes('Cajero/a'))), 'abrir no WhatsApp com o texto');
  // ajustes da arte
  await a.evaluate(() => document.querySelector('.cxs-adv').open = true); await a.set('#cxso_badge', 'URGENTE'); await a.w(600);
  check(await a.evaluate(() => ui.cxs.o.badge === 'URGENTE') && (await a.evaluate(() => document.getElementById('cxs_tx').value)).includes('URGENTE'), 'selo opcional vai para arte e texto');
  let d1 = await dl('cxsdl'); let sz = pngSize(d1.buf);
  check(/^conecta-vaga-.*-fd-pt\.png$/.test(d1.name) && sz.w === 1080 && sz.h === 1350 && d1.buf.length > 30000, 'baixar arte: PNG 1080x1350 (' + d1.name + ', ' + Math.round(d1.buf.length / 1024) + ' KB)');
  fs.copyFileSync(path.join(OUT, d1.name), path.join(OUT, 'B-vaga-roxo-fd.png'));

  sec('C. Salvar, biblioteca, abrir, editar, duplicar, baixar e apagar');
  await a.act('cxssave'); await a.w(1500);
  let docs = await list(); check(docs.length === 1 && docs[0].cat === 'vaga' && docs[0].f.cargo === 'Cajero/a' && docs[0].tx.includes('Cajero/a') && /^data:image\/jpeg/.test(docs[0].th || '') && docs[0].by === ADM[0], 'salvo no Firestore (platform/' + (docs[0] || {}).id + ') com dados, texto e miniatura');
  const id1 = docs[0] && docs[0].id;
  check(await a.evaluate(() => /Salvo|Guardado/.test(document.getElementById('cxs_st').innerText)), 'editor mostra "Salvo"');
  await fill('jornada', 'Lun. a vie., 8 a 17 h'); await a.w(300); await a.act('cxssave'); await a.w(1500);
  docs = await list(); check(docs.length === 1 && docs[0].id === id1 && docs[0].f.jornada === 'Lun. a vie., 8 a 17 h', 'salvar de novo atualiza o mesmo material (não duplica)');
  await a.act('cxsv', '[data-k="lib"]'); await a.w(1500);
  check(await a.locator('.cxs-it').count() === 1 && /Cajero\/a/.test(await a.txt('.cxs-lib')), 'biblioteca lista o material salvo');
  await a.act('cxsldup', '[data-k="' + id1 + '"]'); await a.w(1500);
  docs = await list(); check(docs.length === 2 && docs.some(d => /\((cópia|copia)\)$/.test(d.nm)), 'duplicar cria uma cópia na biblioteca');
  const d2 = await dl('cxsldl"][data-k="' + id1); check(pngSize(d2.buf).w === 1080 && d2.buf.length > 30000, 'baixar direto da biblioteca');
  await a.act('cxslcp', '[data-k="' + id1 + '"]'); await a.w(300); check((await a.evaluate(() => navigator.clipboard.readText())).includes('Lun. a vie.'), 'copiar texto direto da biblioteca');
  await a.set('#cxs_lq', 'copia'); await a.w(500); check(await a.locator('.cxs-it').count() === 1, 'busca na biblioteca'); await a.set('#cxs_lq', ''); await a.w(500);
  await a.act('cxsopen', '[data-k="' + id1 + '"]'); await a.w(1200);
  check(await a.evaluate(() => ui.cxv === 'new' && document.getElementById('cxsf_cargo').value === 'Cajero/a' && ui.cxs.id) === id1 || await a.evaluate(() => ui.cxs.id) === id1, 'abrir carrega o material no editor para editar');
  const dupId = (await list()).find(d => d.id !== id1).id;
  await a.act('cxsv', '[data-k="lib"]'); await a.w(1000); await a.act('cxsldel', '[data-k="' + dupId + '"]'); await a.w(1200);
  check((await list()).length === 1 && await a.locator('.cxs-it').count() === 1, 'apagar (com confirmação) tira da biblioteca e do Firestore');
  check(a.dialogs.some(m => /Apagar|Borrar/.test(m)), 'pede confirmação antes de apagar');

  sec('D. Modelos reutilizáveis');
  await a.act('cxsopen', '[data-k="' + id1 + '"]'); await a.w(1000);
  await a.act('cxssavetpl'); await a.w(1500);
  docs = await list(); const tp = docs.find(d => d.tpl); check(!!tp && docs.length === 2, 'salvar como modelo cria um modelo separado');
  await a.act('cxsv', '[data-k="mdl"]'); await a.w(2500);
  check(await a.locator('canvas[data-cxsthumb]').count() === 18, '18 modelos prontos (6 categorias x 3 estilos) com miniatura');
  check(await a.evaluate(() => [...document.querySelectorAll('canvas[data-cxsthumb]')].every(c => c.dataset.done)), 'miniaturas desenhadas');
  check(await a.locator('[data-act="cxsusetpl"]').count() === 1, 'modelo salvo aparece em "Seus modelos"');
  await a.act('cxsusetpl'); await a.w(1200);
  check(await a.evaluate(() => ui.cxv === 'new' && !ui.cxs.id && ui.cxs.f.cargo === 'Cajero/a'), 'usar modelo abre editor novo com os dados do modelo (sem sobrescrever o modelo)');
  await a.act('cxsv', '[data-k="mdl"]'); await a.w(800);
  await a.act('cxsuse', '[data-k="imovel|foto"]'); await a.w(1000);
  check(await a.evaluate(() => ui.cxs.cat === 'imovel' && ui.cxs.mdl === 'foto' && !Object.values(ui.cxs.f).some(v => v)), 'modelo pronto abre vazio, sem dados inventados');

  sec('E. Imóvel com fotos');
  await a.evaluate(() => { ui.cxs.dirty = false; });
  const png = path.join(OUT, 'foto-teste.png');
  await a.evaluate(() => { const c = document.createElement('canvas'); c.width = 800; c.height = 600; const g = c.getContext('2d'); const gr = g.createLinearGradient(0, 0, 800, 600); gr.addColorStop(0, '#7aa'); gr.addColorStop(1, '#a75'); g.fillStyle = gr; g.fillRect(0, 0, 800, 600); g.fillStyle = '#fff'; g.fillRect(300, 200, 200, 200); window.__png = c.toDataURL('image/png'); });
  fs.writeFileSync(png, Buffer.from((await a.evaluate(() => window.__png)).split(',')[1], 'base64'));
  await a.selectOption('#cxsf_op', 'alu'); await a.dispatchEvent('#cxsf_op', 'input'); await a.selectOption('#cxsf_tipo', 'casa'); await a.dispatchEvent('#cxsf_tipo', 'input');
  await fill('bairro', 'Barrio Teste'); await fill('quartos', '3'); await fill('banheiros', '2'); await fill('valor', 'Gs. 1'); await fill('contato', '0981 111 111');
  for (let i = 0; i < 2; i++) { await a.setInputFiles('input[data-cxsph]', png); await a.w(1200); }
  check(await a.evaluate(() => ui.cxs.ph.length === 2 && ui.cxs.ph.every(p => /^data:image\/jpeg/.test(p))), '2 fotos adicionadas (comprimidas)');
  tx = await a.evaluate(() => document.getElementById('cxs_tx').value);
  check(tx.includes('Casa para alugar') && tx.includes('3 quartos') && tx.includes('2 banheiros'), 'texto do imóvel monta título e características');
  ci = await cvInfo(); check(ci && ci.ink > 200, 'arte com foto desenhada');
  await a.act('cxssave'); await a.w(1800);
  docs = await list(); const im = docs.find(d => d.cat === 'imovel'); check(!!im && im.ph.length === 2, 'fotos salvas junto com o material');
  await a.act('cxsphrm', '[data-k="0"]'); await a.w(500); check(await a.evaluate(() => ui.cxs.ph.length === 1), 'tirar foto');
  fs.writeFileSync(path.join(OUT, 'E-imovel-foto.png'), Buffer.from((await a.evaluate(() => document.getElementById('cxs_cv').toDataURL('image/png'))).split(',')[1], 'base64'));

  sec('F. Só texto e só arte');
  await a.act('cxsmode', '[data-k="txt"]'); await a.w(700);
  check(await a.evaluate(() => !document.getElementById('cxs_cv') && !!document.getElementById('cxs_tx') && !document.querySelector('[data-act="cxsdl"]') && !!document.querySelector('[data-act="cxsdltx"]')), 'só texto: sem arte, com baixar texto');
  const t1 = await dl('cxsdltx'); check(/\.txt$/.test(t1.name) && t1.buf.toString('utf8').includes('Barrio Teste'), 'baixar texto .txt');
  await a.act('cxsmode', '[data-k="art"]'); await a.w(700);
  check(await a.evaluate(() => !!document.getElementById('cxs_cv') && !document.getElementById('cxs_tx')), 'só arte: sem painel de texto');
  await a.act('cxsmode', '[data-k="both"]'); await a.w(500);

  sec('G. Textos prontos');
  await a.act('cxsv', '[data-k="txt"]'); await a.w(600);
  check(await a.locator('.cxs-rt').count() === 7, '7 textos oficiais');
  await a.act('cxstl', '[data-k="pt"]'); await a.w(300); await a.act('cxsrc', '[data-k="regras"]'); await a.w(300); check((await a.evaluate(() => navigator.clipboard.readText())).includes('REGRAS DO GRUPO'), 'copiar texto pronto (PT)');
  await a.act('cxstl', '[data-k="es"]'); await a.w(300); await a.act('cxsrc', '[data-k="regras"]'); await a.w(300); check((await a.evaluate(() => navigator.clipboard.readText())).includes('REGLAS DEL GRUPO'), 'texto pronto em espanhol');
  a.autoDialog = true; await a.evaluate(() => { ui.cxs.dirty = false; });
  await a.act('cxsre', '[data-k="convite"]'); await a.w(800);
  check(await a.evaluate(() => ui.cxv === 'new' && ui.cxs.mode === 'txt' && document.getElementById('cxs_tx').value.includes('Entrá acá')), '"Editar e salvar" abre o texto no editor');
  await a.act('cxssave'); await a.w(1500);
  check((await list()).some(d => d.mode === 'txt' && d.tx.includes('Entrá acá')), 'texto pronto editado é salvo na biblioteca');

  sec('H. Todas as categorias, modelos e formatos desenham sem erro (dados longos)');
  const long = 'Texto bastante comprido para testar quebra de linha automática na arte sem sair da área';
  const res = await a.evaluate(async long => { const out = []; for (const c of CXS_CAT) for (const md of ['roxo', 'claro', 'foto']) for (const f of ['sq', 'fd', 'st']) { const m = cxsNew(c.k, { mdl: md, fmt: f, ml: 'es' }); c.f.forEach(x => { m.f[x.k] = x.t === 'sel' ? Object.keys(x.o)[0] : x.t === 'date' ? '2026-12-20' : x.t === 'list' ? [long, 'Item dos', 'Item tres', 'Item cuatro', 'Item cinco'].join('\n') : (x.k === 'contato' ? '0981 222 333 · rrhh@empresa-teste.com.py' : long) }); if (md === 'foto') m.ph = [window.__png]; try { const cv = await cxsDraw(document.createElement('canvas'), m, false); out.push([c.k, md, f, cv.width + 'x' + cv.height, cv.toDataURL('image/jpeg', .8)]) } catch (e) { out.push([c.k, md, f, 'ERRO ' + e.message]) } } return out; }, long);
  const errs = res.filter(r => /ERRO/.test(r[3])); check(res.length === 54 && !errs.length, '54 combinações desenhadas (6 x 3 x 3)', errs.map(e => e.join(' ')).join(' | '));
  for (const r of res) if (r[4]) fs.writeFileSync(path.join(OUT, 'H-' + r[0] + '-' + r[1] + '-' + r[2] + '.jpg'), Buffer.from(r[4].split(',')[1], 'base64'));
  const txs = await a.evaluate(long => CXS_CAT.map(c => { const m = cxsNew(c.k, { ml: 'pt' }); c.f.forEach(x => { m.f[x.k] = x.t === 'sel' ? Object.keys(x.o)[0] : x.t === 'date' ? '2026-12-20' : 'Valor ' + x.k }); return [c.k, cxsText(m)] }), long);
  check(txs.every(([k, t]) => t.length > 80 && !/undefined|null|\[object/.test(t)), 'textos das 6 categorias sem falhas (undefined/null)');
  fs.writeFileSync(path.join(OUT, 'textos.txt'), txs.map(([k, t]) => '=== ' + k + '\n' + t).join('\n\n'));

  sec('I. Celular (390 px)');
  const B = await L.open({ w: 390, central: true }); const b = B.p;
  await b.route('**/sitio/guia_stats.php', r => r.fulfill({ contentType: 'application/json', body: JSON.stringify({ ok: true, v: 1, x: {}, xd: {} }) }));
  await b.goto('https://araujotechsistemas.com/admin/'); await b.w(2500);
  await b.fill('#lg_user', ADM[0]); await b.fill('#lg_pass', ADM[1]); await b.press('#lg_pass', 'Enter'); await b.w(5000);
  await b.evaluate(() => { ui.cgv = 'cx'; ui.cxv = 'new'; ui.cxs = null; localStorage.removeItem('cxs_draft'); render(); }); await b.w(1500);
  await b.screenshot({ path: path.join(OUT, 'I-celular-criar.png'), fullPage: false });
  const ov = await b.evaluate(() => ({ sw: document.documentElement.scrollWidth, iw: innerWidth, pvTop: document.getElementById('cxs_cv').getBoundingClientRect().top, formTop: document.getElementById('cxsf_cargo').getBoundingClientRect().top }));
  check(ov.sw <= ov.iw + 1, 'sem rolagem lateral no celular', JSON.stringify(ov));
  check(ov.pvTop < ov.formTop, 'no celular a prévia vem antes dos campos');
  for (const v of ['mdl', 'txt', 'lib']) { await b.evaluate(v => { ui.cxv = v; render(); }, v); await b.w(2000); const o2 = await b.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1); check(o2, 'sub-aba ' + v + ' cabe no celular'); await b.screenshot({ path: path.join(OUT, 'I-celular-' + v + '.png') }); }
  await a.evaluate(() => { ui.cxv = 'new'; ui.cxs = cxsNew('vaga'); render(); }); await a.w(1200);
  await a.screenshot({ path: path.join(OUT, 'J-computador-criar.png') });

  sec('Z. Erros');
  check(!a.errs.length && !b.errs.length, 'nenhum erro de JavaScript', a.errs.concat(b.errs).join(' | '));
  info('console: ' + (a.cons || []).concat(b.cons || []).slice(0, 5).join(' | '));
  info('imagens em ' + OUT);
  await L.done();
})().catch(e => { console.error(e); process.exit(1); });
