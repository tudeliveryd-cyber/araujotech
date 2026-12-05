#!/usr/bin/env python3
"""Gera o link que abre a Central com "Crear evento en Conecta" já preenchido.
Uso: python3 tools/cxev_link.py evento.json
Campos: t, s, org, d, qd (one|var|w|m), data, df, rf, hora, hf, local, end, z, wa, ef (gra|pag), val, url,
ph / lg = caminho de imagem no próprio araujotechsistemas.com (ex.: /img/cx/cartaz.jpg).
O link só preenche o formulário: quem abre confere, completa e toca Publicar."""
import base64, json, sys
o = json.load(open(sys.argv[1], encoding='utf-8'))
b = base64.urlsafe_b64encode(json.dumps(o, ensure_ascii=False, separators=(',', ':')).encode()).decode().rstrip('=')
print('https://araujotechsistemas.com/admin/#cxev=' + b)
