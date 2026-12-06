#!/usr/bin/env python3
"""Gera o link que abre a Central e marca, em várias fichas de uma vez, os horários de comida
e o "Também serve" (filtros do "Onde comer agora?"). Só marca no editor: quem abre confere e toca Salvar.
Uso: python3 tools/gucm_link.py lista.txt   (uma linha por negócio: "Boi de Ouro: almoço, janta, pizza, hambúrguer")"""
import base64, json, re, sys, unicodedata
def nm(s): return unicodedata.normalize('NFD', s.lower()).encode('ascii', 'ignore').decode()
W = [(r'cafe da manha|desayuno|cafe', ('tu', 'de'), ('cm', 'caf')), (r'almoco|almuerzo', ('tu', 'al')),
     (r'lanche da tarde|merienda|merenda', ('tu', 'me')), (r'janta|jantar|cena', ('tu', 'ce')),
     (r'pizza', ('cm', 'piz')), (r'hamburg|burger|lomit|lanche(?! da tarde)|sanduiche|sandwich', ('cm', 'lan')),
     (r'acai|sorvete|helado|gelato', ('cm', 'hel'))]
out = []
for ln in open(sys.argv[1], encoding='utf-8'):
    if ':' not in ln: continue
    n, rest = ln.split(':', 1); it = {'n': n.strip(), 'tu': [], 'cm': []}
    for w in [nm(x).strip() for x in re.split(r'[,;/]| e | y ', rest)]:
        for rx, *ks in W:
            if w and re.search(rx, w):
                for f, v in ks:
                    if v not in it[f]: it[f].append(v)
                break
    out.append(it); print(it, file=sys.stderr)
b = base64.urlsafe_b64encode(json.dumps(out, ensure_ascii=False, separators=(',', ':')).encode()).decode().rstrip('=')
print('https://araujotechsistemas.com/admin/#gucm=' + b)
