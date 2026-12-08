#!/usr/bin/env python3
"""Criptografa o conteúdo privado da Central da Equipe (respostas com preços e artes de venda).

Uso:  EQ_SENHA='...' python3 tools/equipe_cripto.py /mnt/project-files/guia/equipe/privado.json
Gera araujo-tech-site/img/guia/divulgacao/equipe.enc.json (AES-GCM 256, chave PBKDF2-SHA256).
A senha e o arquivo de origem NUNCA entram no repositório; a página (guia/equipe.php) descriptografa no navegador.
"""
import base64, json, os, sys
from cryptography.hazmat.primitives.ciphers.aead import AESGCM
from cryptography.hazmat.primitives.kdf.pbkdf2 import PBKDF2HMAC
from cryptography.hazmat.primitives import hashes

ITER = 250000
pw = os.environ.get('EQ_SENHA', '')
if len(pw) < 10: sys.exit('defina EQ_SENHA (mínimo 10 caracteres)')
src = json.load(open(sys.argv[1], encoding='utf8'))
for a in src.get('art', []):  # imagens viram data URL dentro do pacote criptografado
    if 'f' in a:
        a['u'] = 'data:image/jpeg;base64,' + base64.b64encode(open(a.pop('f'), 'rb').read()).decode()
data = json.dumps(src, ensure_ascii=False, separators=(',', ':')).encode()
salt, iv = os.urandom(16), os.urandom(12)
key = PBKDF2HMAC(hashes.SHA256(), 32, salt, ITER).derive(pw.encode())
ct = AESGCM(key).encrypt(iv, data, None)
b = lambda x: base64.b64encode(x).decode()
out = os.path.join(os.path.dirname(__file__), '..', 'araujo-tech-site', 'img', 'guia', 'divulgacao', 'equipe.enc.json')
json.dump({'v': 1, 'n': ITER, 's': b(salt), 'i': b(iv), 'd': b(ct)}, open(out, 'w'))
print('ok', os.path.getsize(out), 'bytes ->', os.path.relpath(out))
