/* Araújo Tech · verificação de licença
   Uso: <script src="https://araujotechsistemas.com/licencia.js" data-cliente="codigo-do-cliente"></script>
   Opcional: data-publico="1" nas páginas que o público vê (mostra um aviso neutro, sem falar de pagamento).
   Se o admin marcar o cliente como suspenso, o sistema fica bloqueado. Ao reativar, libera sozinho. */
(function () {
  var me = document.currentScript;
  if (!me) return;
  var id = (me.getAttribute('data-cliente') || '').trim();
  if (!id) return;
  var publico = me.getAttribute('data-publico') === '1';
  var KEY = 'AIzaSyBCz2X9BOgO4UZKaXppxlGbiN59qBvUR_U';
  var URL = 'https://firestore.googleapis.com/v1/projects/araujotech-catalogos/databases/(default)/documents/licencias/' + encodeURIComponent(id) + '?key=' + KEY;
  var CK = 'atlic_' + id;
  var pt = /^pt/i.test(navigator.language || '');
  var WA = '595982086171';
  var box = null;

  function txt(es, ptx) { return pt ? ptx : es; }
  // Logo do próprio sistema (o ícone da página onde o script está: Agenda, Caixa, Púlpito...)
  var SYSN = { agenda: 'Agenda', caja: 'Caixa de Entregas', pulpito: 'Meu Púlpito', iglesia: 'Igrejas' };
  function appIcon() {
    var l = document.querySelector('link[rel="apple-touch-icon"]') || document.querySelector('link[rel~="icon"]');
    return l && l.href ? String(l.href).replace(/"/g, '%22') : '';
  }

  function show(name, sys) {
    if (box) return;
    var css = document.createElement('style');
    css.textContent = '#atlic{position:fixed;inset:0;z-index:2147483647;background:rgba(18,8,34,.96);display:flex;align-items:center;justify-content:center;padding:20px;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}' +
      '#atlic .c{background:#fff;color:#1A1222;border-radius:20px;max-width:420px;width:100%;padding:28px 24px;text-align:center;box-shadow:0 30px 80px rgba(0,0,0,.4)}' +
      '#atlic .i{width:56px;height:56px;border-radius:50%;background:#F3ECFB;color:#8A12D6;display:grid;place-items:center;margin:0 auto 14px}' +
      '#atlic .i.has{width:88px;height:88px;border-radius:22px;background:#fff;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.08)}#atlic .i.has svg{display:none}#atlic .i img{width:100%;height:100%;object-fit:contain;display:block}' +
      '#atlic h2{margin:0 0 8px;font-size:21px}#atlic p{margin:0 0 18px;font-size:15px;line-height:1.5;color:#5F566B}' +
      '#atlic a{display:inline-flex;align-items:center;gap:8px;background:#8A12D6;color:#fff;text-decoration:none;font-weight:700;padding:12px 20px;border-radius:12px;font-size:15px}' +
      '#atlic small{display:block;margin-top:16px;font-size:12px;color:#8a8196}';
    document.head.appendChild(css);
    box = document.createElement('div');
    box.id = 'atlic';
    var lock = '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>';
    var icon = appIcon();
    lock = '<div class="i' + (icon ? ' has' : '') + '">' + (icon ? '<img src="' + icon + '" alt="" onerror="this.parentNode.className=\'i\';this.remove()">' : '') + lock + '</div>';
    var foot = '<small>' + (SYSN[sys] ? SYSN[sys] + ' · ' : '') + 'Araújo Tech Sistemas</small>';
    var msg = encodeURIComponent(txt('Hola, quiero reactivar mi sistema', 'Olá, quero reativar meu sistema') + (name ? ' (' + name + ')' : ''));
    box.innerHTML = publico
      ? '<div class="c">' + lock + '<h2>' + txt('No disponible por el momento', 'Indisponível no momento') + '</h2><p>' + txt('Este sistema está temporalmente fuera de servicio. Volvé a intentar más tarde.', 'Este sistema está temporariamente fora do ar. Tente novamente mais tarde.') + '</p>' + foot + '</div>'
      : '<div class="c">' + lock + '<h2>' + txt('Sistema suspendido', 'Sistema suspenso') + '</h2><p>' + txt('El acceso está pausado por falta de pago. Para reactivarlo, comunicate con Araújo Tech. Tus datos están guardados.', 'O acesso está pausado por falta de pagamento. Para reativar, fale com a Araújo Tech. Seus dados estão guardados.') + '</p><a href="https://wa.me/' + WA + '?text=' + msg + '" target="_blank" rel="noopener">WhatsApp 0982 086 171</a>' + foot + '</div>';
    (document.body || document.documentElement).appendChild(box);
    try { document.documentElement.style.overflow = 'hidden'; } catch (e) {}
  }
  function hide() {
    if (!box) return;
    box.remove(); box = null;
    try { document.documentElement.style.overflow = ''; } catch (e) {}
  }
  function apply(st, name, sys) { if (st === 'suspenso') show(name, sys); else hide(); }
  // Plan y funciones (Agenda): el sistema escucha el evento 'atlic' y aplica lo que el admin activó
  function fv(v) {
    if (!v) return null;
    if ('stringValue' in v) return v.stringValue;
    if ('booleanValue' in v) return v.booleanValue;
    if ('integerValue' in v) return +v.integerValue;
    if ('doubleValue' in v) return v.doubleValue;
    if ('mapValue' in v) { var o = {}, f = v.mapValue.fields || {}; for (var k in f) o[k] = fv(f[k]); return o; }
    if ('arrayValue' in v) return (v.arrayValue.values || []).map(fv);
    return null;
  }
  function emit(p) {
    if (!p || !p.plan) return;
    window.ATLIC = p;
    try { window.dispatchEvent(new CustomEvent('atlic', { detail: p })); } catch (e) {}
  }

  // estado guardado: bloqueia mesmo sem internet
  try { var c = JSON.parse(localStorage.getItem(CK) || 'null'); if (c && c.s) apply(c.s, c.n, c.y); if (c && c.p) emit(c.p); } catch (e) {}

  function check() {
    fetch(URL, { cache: 'no-store' }).then(function (r) {
      if (r.status === 404) return { fields: {} };
      return r.ok ? r.json() : null;
    }).then(function (d) {
      if (!d) return;
      var f = d.fields || {};
      var st = f.status && f.status.stringValue || 'activo';
      var nm = f.name && f.name.stringValue || '';
      var sy = f.sys && f.sys.stringValue || '';
      var pl = f.plan ? { plan: fv(f.plan), pros: f.pros ? fv(f.pros) : null, feats: f.feats ? fv(f.feats) : {} } : null;
      try { localStorage.setItem(CK, JSON.stringify({ s: st, n: nm, y: sy, p: pl, t: Date.now() })); } catch (e) {}
      apply(st, nm, sy);
      emit(pl);
    }).catch(function () {});
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', check); else check();
  setInterval(check, 5 * 60 * 1000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) check(); });
})();
