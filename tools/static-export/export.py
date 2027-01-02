#!/usr/bin/env python3
"""Export the locally running WordPress draft to static files in docs/.

Usage: export.py BASE_URL IMAGE_DIR
  BASE_URL   local WordPress built from ab-assets/setup.php, e.g. http://127.0.0.1:8899
  IMAGE_DIR  folder of downloaded images, named by the keys of ab-assets/images.json.
             An image that is missing there keeps its original remote URL.
Needs: beautifulsoup4, pillow
"""
import io, json, re, shutil, sys, urllib.request
from pathlib import Path
from urllib.parse import urldefrag
from bs4 import BeautifulSoup
from PIL import Image

BASE = sys.argv[1].rstrip('/')
IMG_DIR = Path(sys.argv[2])
ROOT = Path(__file__).resolve().parents[2]
OUT = ROOT / 'docs'
IMAGES = json.loads((ROOT / 'ab-assets/images.json').read_text())
CONTENT = json.loads((ROOT / 'ab-assets/v2-content.json').read_text())

PAGES = ['', 'veridion', 'pulse-news', 'videos', 'music', 'shop', 'about', 'press-kit', 'contact']
PAGES += [c['slug'] for c in CONTENT['characters']] + [s['slug'] for s in CONTENT['stories']]

# Category archives are covered by sections of the hub pages.
CATEGORIES = {
    'most-wanted': 'veridion/#most-wanted',
    'triumvirate': 'veridion/#triumvirate',
    'veridion-lore': 'veridion/#veridion-lore',
    'pulse-news': 'pulse-news/',
}

# Notes to the site owner in the WordPress draft that visitors should not see.
DROP_PARAGRAPHS = ('Plugin slot:', 'To add a character:', 'To publish a new dispatch:', 'Sample bio',
                   'Add Spotify', 'Add press quotes', 'Add the email address', 'Profile source:')
DROP_SENTENCES = (
    ' Publish a new post in the Pulse News category and it appears here automatically.',
    ' Add a post to the Veridion Lore category to add it here.',
    ' Add the album cover and its streaming links here.',
    ' Link a filtered shop search or collection here.',
    ' Replace the sample text and add high-resolution photos before sending this page out.',
    ' Add high-resolution press photos and the press logo pack here.',
    ' If you move the store to WordPress later, WooCommerce can replace these links with products you sell right here.',
    ' or use the form below',
    'Alpha Diablo, Jen Powers, Derek Payne and Boss Nokia are the portraits shown under Triumviratus Noctis on artificial.black. ',
    ' To add a ruler: Posts → Add New, then tick the ',
)
DROP_HEADINGS = ('Press quotes', 'Send a message')


def fetch(url):
    opener = urllib.request.build_opener(urllib.request.ProxyHandler({}) if url.startswith(BASE) else urllib.request.ProxyHandler())
    with opener.open(url, timeout=60) as r:
        return r.read()


def save(path, data):
    p = OUT / path
    p.parent.mkdir(parents=True, exist_ok=True)
    p.write_bytes(data if isinstance(data, bytes) else data.encode())


def clean_copy(soup):
    for p in soup.select('main p'):
        text = p.get_text(' ', strip=True)
        if text.startswith(DROP_PARAGRAPHS) or text.startswith('Originally published on artificial.black'):
            prev = p.find_previous_sibling()
            p.decompose()
            # A rule that only introduced the removed credit line goes too.
            if prev is not None and prev.name == 'hr' and prev.find_next_sibling() is None:
                prev.decompose()
            continue
        if 'To add a ruler:' in text:
            p.string = 'Dee Trealout, Jeffery Hodson and Carolyn Smith hold the corporate offices of the shadow government.'
            continue
        for node in list(p.find_all(string=True)):
            new = node
            for s in DROP_SENTENCES:
                new = new.replace(s, '')
            new = new.replace('Checkout stays on shop.artificial.black for now, and every', 'Checkout is on shop.artificial.black. Every')
            if new != node:
                node.replace_with(new)
    for h in soup.select('main h2'):
        if h.get_text(strip=True) in DROP_HEADINGS:
            h.decompose()
    for li in soup.select('main li'):
        if '(current site)' in li.get_text():
            li.decompose()
    for s in soup.select('.ab-mailing'):  # needs a newsletter service
        s.decompose()
    for h in soup.select('main h2'):
        if h.get_text(strip=True) == 'Veridion Lore':
            h.find_parent(class_='ab-section')['id'] = 'veridion-lore'


def add_logo(soup, home):
    """WordPress drops the site logo because its file is remote, so place it here."""
    if not (OUT / 'assets/images/logo-header.png').exists():
        return
    up = '' if home == './' else '../'
    with Image.open(OUT / 'assets/images/logo-header.png') as im:
        ratio = im.height / im.width
    for parent, width in (('header.ab-header', 220), ('footer.ab-footer .wp-block-column', 180)):
        box = soup.new_tag('div', attrs={'class': 'wp-block-site-logo ab-logo'})
        a = soup.new_tag('a', href=home, rel='home')
        a.append(soup.new_tag('img', attrs={'src': up + 'assets/images/logo-header.png', 'alt': 'artificial.black', 'class': 'custom-logo',
                                            'width': str(width), 'height': str(round(width * ratio)), 'style': 'height:auto;max-width:100%'}))
        box.append(a)
        soup.select_one(parent).insert(0, box)


def embeds(soup):
    for fig in soup.select('figure.wp-block-embed'):
        m = re.search(r'watch\?v=([\w-]{11})', str(fig))
        if not m:
            raise SystemExit('unrecognised embed')
        box = fig.select_one('.wp-block-embed__wrapper')
        box.clear()
        box.append(soup.new_tag('iframe', src=f'https://www.youtube-nocookie.com/embed/{m[1]}', title='YouTube video player',
                                width='560', height='315', loading='lazy', allowfullscreen='',
                                allow='encrypted-media; picture-in-picture; fullscreen',
                                referrerpolicy='strict-origin-when-cross-origin'))


def export_page(slug, image_map):
    html = fetch(f'{BASE}/{slug}/' if slug else f'{BASE}/').decode()
    up = '../' if slug else ''
    soup = BeautifulSoup(html, 'html.parser')
    for link in soup.select('link[rel]'):
        if {'alternate', 'https://api.w.org/', 'EditURI', 'shortlink', 'canonical', 'dns-prefetch'} & set(link['rel']):
            link.decompose()
    for s in soup.select('script[type="speculationrules"], #wp-emoji-settings, #wp-emoji-styles-inline-css, meta[name="generator"]'):
        s.decompose()
    for s in soup.select('script:not([src])'):
        if 'wp-emoji' in s.get_text():
            s.decompose()
    clean_copy(soup)
    embeds(soup)
    add_logo(soup, up or './')
    lead = soup.select_one('main .ab-lead') or next((p for p in soup.select('main p') if len(p.get_text()) > 60), None)
    if lead and not soup.select_one('meta[name="description"]'):
        text = ' '.join(lead.get_text().split())
        if len(text) > 160:
            text = text[:157].rsplit(' ', 1)[0] + '…'
        soup.head.append(soup.new_tag('meta', attrs={'name': 'description', 'content': text}))

    def internal(url):
        url, frag = urldefrag(url)
        path = url[len(BASE):] if url.startswith(BASE) else url
        path = path.strip('/')
        if path.startswith('category/'):
            target = CATEGORIES[path.split('/')[-1]]
        elif path in PAGES:
            target = f'{path}/' if path else ''
        else:
            raise SystemExit(f'{slug}: unexpected internal link {url}')
        if frag:
            target = target.split('#')[0] + '#' + frag
        return (up + target) or './'

    for a in soup.select('a[href]'):
        h = a['href']
        if h.startswith(BASE) or (h.startswith('/') and not h.startswith('//')):
            a['href'] = internal(h)
    out = str(soup)
    for remote, local in image_map.items():
        for form in (remote, remote.replace('&', '&amp;'), remote.replace('&', '&#038;')):
            out = out.replace(form, up + local)
    def asset(m):
        path = m[1].split('?')[0]
        dest = 'assets/wp/' + path.split('/wp-', 1)[1].split('/', 1)[1]
        if not (OUT / dest).exists():
            save(dest, fetch(BASE + path))
        return ('./' if not up else up) + dest
    out = re.sub(re.escape(BASE) + r'(/wp-(?:includes|content)/[^"\'\s)]+)', asset, out)
    def font(m):
        dest = 'assets/fonts/' + m[0].rsplit('/', 1)[1]
        if not (OUT / dest).exists():
            save(dest, fetch(m[0]))
        return up + dest
    out = re.sub(r'https://fonts\.gstatic\.com/[^"\'\s)]+', font, out)
    if BASE in out or BASE.replace('/', '\\/') in out:
        raise SystemExit(f'{slug}: local URL left in output')
    save(f'{slug}/index.html' if slug else 'index.html', out)


def main():
    if OUT.exists():
        cname = (OUT / 'CNAME').read_bytes() if (OUT / 'CNAME').exists() else None
        shutil.rmtree(OUT)
    else:
        cname = None
    save('.nojekyll', '')
    if cname:
        save('CNAME', cname)
    image_map, missing = {}, []
    for name, (url, *_ ) in IMAGES.items():
        src = IMG_DIR / name
        if src.exists():
            data = src.read_bytes()
            im = Image.open(io.BytesIO(data))
            if name == 'logo.png':
                buf = io.BytesIO()
                im.crop(im.getchannel('A').getbbox()).save(buf, 'PNG')
                save('assets/images/logo-header.png', buf.getvalue())
            elif im.format != 'JPEG':  # several ".jpg" sources are really large PNGs
                im = im.convert('RGBA')
                flat = Image.new('RGB', im.size, '#000')
                flat.paste(im, mask=im.getchannel('A'))
                buf = io.BytesIO()
                flat.save(buf, 'JPEG', quality=85, optimize=True, progressive=True)
                data = buf.getvalue()
            save(f'assets/images/{name}', data)
            image_map[url] = f'assets/images/{name}'
        else:
            missing.append(name)
    for slug in PAGES:
        export_page(slug, image_map)
    save('404.html', (Path(__file__).parent / '404.html').read_bytes())
    print(f'{len(PAGES)} pages, {len(image_map)} local images, {len(missing)} still remote')


main()
