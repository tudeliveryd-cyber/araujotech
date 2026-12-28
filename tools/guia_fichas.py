# SÓ LEITURA: lista as fichas da Guía cadastradas na Central e diz se cada uma aparece no site e em qual seção.
# Uso: python3 tools/guia_fichas.py
# Não escreve nada: só lê o documento público platform/sitio (campo gdir), como o site faz.
import json, urllib.request
K = 'AIzaSyBCz2X9BOgO4UZKaXppxlGbiN59qBvUR_U'
U = 'https://firestore.googleapis.com/v1/projects/araujotech-catalogos/databases/(default)/documents/platform/sitio?key=' + K + '&mask.fieldPaths=gdir'

def un(v):
    k = list(v)[0]; x = v[k]
    if k == 'mapValue': return {a: un(b) for a, b in x.get('fields', {}).items()}
    if k == 'arrayValue': return [un(y) for y in x.get('values', [])]
    return x

def status(x):
    # mesmas regras de araujo-tech-site/sitio/guia_lib.php
    if x.get('on', True) is False: return 'NÃO aparece: ficha desligada'
    if x.get('vs') == 'cer': return 'NÃO aparece: marcada como fechada'
    if x.get('vs') == 'fue': return 'NÃO aparece: fora de Santa Rita'
    pr, td, qk = bool(x.get('pr')), bool(x.get('td')), bool(x.get('qk'))
    if not (pr or td or qk): return 'NÃO aparece: sem plano, não é aliado nem cadastro rápido'
    if pr and (x.get('po') or x.get('dp')): sec = 'Destacados + Recomendados' + (' + Slider' if x.get('po') else '')  # 11/12: plano maior inclui os de baixo
    elif pr and (x.get('rc') or x.get('dp') or x.get('po')): sec = 'Recomendados'
    elif td: sec = 'Aliados Tu Delivery'
    else: sec = 'só nas categorias/busca'
    ci = str(x.get('ci') or '').strip()
    if ci and ci.lower() != 'santa rita':  # 11/12: empresa de outra cidade: seção própria, fora das listas de Santa Rita
        sec = ('Recomendados de outras cidades' if pr else 'só nas categorias/busca (outras cidades)') + (' + Destacados' if pr and (x.get('po') or x.get('dp')) else '') + (' + Slider' if pr and x.get('po') else '') + f' [{ci}]'
    return 'aparece: ' + sec + (' (fechado temporariamente)' if x.get('vs') == 'tmp' else '')

d = json.loads(urllib.request.urlopen(U, timeout=40).read())
fs = un(d['fields']['gdir']) if 'gdir' in d.get('fields', {}) else []
rows = sorted(((status(x), str(x.get('n') or '(sem nome)')) for x in fs if isinstance(x, dict)), key=lambda r: (not r[0].startswith('NÃO'), r[0], r[1].lower()))
for s, n in rows: print(f'{n} | {s}')
print(f'\nTotal: {len(rows)} fichas, {sum(1 for s, _ in rows if not s.startswith("NÃO"))} aparecem no site.')
