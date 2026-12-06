// SÓ LEITURA: fotografa páginas públicas (celular e computador) e imprime as imagens no log (IMG64).
const { chromium } = require('playwright');
const URLS = (process.env.URLS || 'https://guiadesantarita.com/').split(/\s+/).filter(Boolean), FULL = process.env.FULL === '1';
(async () => { const b = await chromium.launch();
  for (const u of URLS.filter(x => x.startsWith('nav:'))) { const [uu, t] = u.slice(4).split('|@'); try { await require('./nav_capa')(b, uu, t || '') } catch (e) { console.log('NAV ERR', e.message) } } /* 'nav:endereço|@hora' = teste de navegação da capa */
  if (URLS.every(x => x.startsWith('nav:'))) { await b.close(); return }
  const SIZES = process.env.WS ? process.env.WS.split(',').map(w => [+w < 700 ? 'mob' + w : 'desk' + w, +w, +w < 700 ? 844 : 860, +w < 700]) : [['mob', 390, 844, true], ['desk', 1366, 860, false]]; /* WS=390,1280,1920: larguras extras */
  for (const [nm, W, H, mob] of SIZES) {
    const ctx = await b.newContext({ viewport: { width: W, height: H }, isMobile: mob, hasTouch: mob, locale: 'es-PY', timezoneId: 'America/Asuncion', deviceScaleFactor: +(process.env.DPR || 1) });
    for (const [i, u] of URLS.filter(x => !x.startsWith('nav:')).entries()) { const p = await ctx.newPage(); const errs = []; p.on('pageerror', e => errs.push(e.message));
      try { const [uu, ...clk0] = u.split('|'); const tm = clk0[0] && clk0[0].startsWith('@') ? clk0.shift().slice(1) : ''; const clk = clk0; if (tm) await p.clock.install({ time: new Date(tm + '-03:00') }); /* '@2026-12-07T10:30' = relógio de Santa Rita nessa hora */ await p.goto(uu, { waitUntil: 'load', timeout: 60000 }); await p.waitForTimeout(6000); for (const c of clk) { await p.locator(c).first().click({ timeout: 15000 }); await p.waitForTimeout(4000); } /* 'endereço|seletor|seletor': toca nesses itens antes da foto */ if (FULL) { const hh = await p.evaluate(() => document.body.scrollHeight); for (let y = 0; y < hh; y += Math.round(H * 0.8)) { await p.evaluate(v => window.scrollTo(0, v), y); await p.waitForTimeout(350); } await p.evaluate(() => window.scrollTo(0, 0)); await p.waitForTimeout(1500); } } catch (e) { console.log('ERR', u, e.message); }
      if (mob) console.log('OVER', nm, i, JSON.stringify(await p.evaluate(W => { const o = []; for (const e of document.querySelectorAll('body *')) { const b = e.getBoundingClientRect(); if (!b.width || b.right <= W + 1) continue; let a = e.parentElement, c = false; while (a && a !== document.body) { if (/(auto|scroll|hidden|clip)/.test(getComputedStyle(a).overflowX)) { c = true; break } a = a.parentElement } if (!c) o.push((e.id ? '#' + e.id : '') + '.' + String(e.className).slice(0, 40) + '<' + e.tagName + '> r=' + Math.round(b.right) + ' top=' + Math.round(b.top + scrollY)) } return [document.documentElement.scrollWidth, o.slice(0, 25)] }, W).catch(e => e.message))); /* elementos que passam da largura da tela */
      const buf = await p.screenshot({ type: 'jpeg', quality: 70, fullPage: FULL }); const s = buf.toString('base64');
      console.log('PAGE', nm, i, u, 'altura', await p.evaluate(() => document.body.scrollHeight).catch(() => 0), errs.length ? 'ERROS ' + errs.join(' | ').slice(0, 300) : '');
      if (nm === 'desk') console.log('LINKS', i, JSON.stringify(await p.evaluate(() => [...document.querySelectorAll('a[href]')].map(a => a.textContent.trim().slice(0, 30) + ' => ' + a.href)).catch(() => [])));
      for (let k = 0; k < s.length; k += 60000) console.log('IMG64 ' + nm + '-' + i + '.jpg ' + s.slice(k, k + 60000));
      await p.close(); }
    await ctx.close(); }
  await b.close(); })();
