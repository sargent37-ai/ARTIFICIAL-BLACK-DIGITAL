#!/usr/bin/env python3
"""Download the images listed in ab-assets/images.json. Usage: fetch-images.py IMAGE_DIR"""
import json, sys, urllib.request
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path

out = Path(sys.argv[1])
out.mkdir(parents=True, exist_ok=True)
images = json.loads((Path(__file__).resolve().parents[2] / 'ab-assets/images.json').read_text())


def get(item):
    name, (url, *_) = item
    if (out / name).exists():
        return
    try:
        req = urllib.request.Request(url, headers={'User-Agent': 'Mozilla/5.0', 'Accept': 'image/jpeg,image/png,image/*'})
        with urllib.request.urlopen(req, timeout=60) as r:
            data, kind = r.read(), r.headers.get_content_type()
        if not kind.startswith('image/'):
            raise ValueError(f'got {kind}')
        (out / name).write_bytes(data)
    except Exception as e:
        print('failed', name, e)


with ThreadPoolExecutor(6) as pool:
    list(pool.map(get, images.items()))
