#!/usr/bin/env python3
"""11/12: capa da Guía mais rápida.

O guia/index.html continua sendo o arquivo que a gente edita (tudo junto, como sempre).
Na hora de publicar (workflow guia.yml), este script tira o CSS grande do <head> e o JavaScript grande
do fim da página para dois arquivos com o "carimbo" do conteúdo no nome (gsr-<hash>.css / .js).
O celular guarda esses arquivos por 1 ano (o nome muda sozinho quando o conteúdo muda), então
a partir da 2ª visita a página baixa só uns 25 KB de HTML em vez de ~450 KB.

Uso: guia_split.py <index.html a reescrever> <pasta dos arquivos> <endereço da pasta, ex.: /guia/a>
"""
import hashlib
import os
import re
import sys

MIN = 20000  # só blocos grandes (os pequenos continuam dentro da página)


def main(path, outdir, prefix):
    s = open(path, encoding='utf8').read()
    os.makedirs(outdir, exist_ok=True)
    prefix = prefix.rstrip('/')
    moved = 0

    def put(code, ext):
        h = hashlib.sha1(code.encode('utf8')).hexdigest()[:10]
        name = 'gsr-%s.%s' % (h, ext)
        with open(os.path.join(outdir, name), 'w', encoding='utf8') as f:
            f.write(code)
        return prefix + '/' + name

    # aspas simples de propósito: o index.php troca href="/guia/ por href="/ no domínio próprio,
    # e esta pasta precisa continuar em /guia/a/
    def css(m):
        nonlocal moved
        if len(m.group(1)) < MIN:
            return m.group(0)
        moved += 1
        return "<link rel='stylesheet' href='%s'>" % put(m.group(1), 'css')

    def js(m):
        nonlocal moved
        if len(m.group(1)) < MIN:
            return m.group(0)
        moved += 1
        return "<script src='%s'></script>" % put(m.group(1), 'js')

    s = re.sub(r'<style>(.*?)</style>', css, s, flags=re.S)
    s = re.sub(r'<script>(.*?)</script>', js, s, flags=re.S)
    assert moved >= 2, 'esperava separar o CSS e o JS grandes da capa (achei %d)' % moved
    open(path, 'w', encoding='utf8').write(s)
    print('capa separada: %d blocos, HTML agora com %d KB' % (moved, len(s.encode('utf8')) // 1024))


if __name__ == '__main__':
    main(*sys.argv[1:4])
