#!/usr/bin/env python3
"""Puts the sports library's pictures into brands/sports/img/ as screenshots (dev tool; needs Pillow and Chrome or Chromium).

  python build/sports-pictures.py FOLDER            every picture in FOLDER
  python build/sports-pictures.py FOLDER boxing-2   only the ones named

FOLDER has the source pictures, named <sport>-<n>.jpg or .png. Each is opened in the browser and screenshotted pixel for pixel;
the screenshot is saved as <sport>-<n>.webp and, half as wide, <sport>-<n>-s.webp. The sources are not copied.
What each picture shows is in brands/sports/pictures.json.
"""
import concurrent.futures as cf, glob, html, os, pathlib, shutil, subprocess, sys, tempfile
from PIL import Image

ROOT = pathlib.Path(__file__).resolve().parent.parent
OUT = ROOT / 'brands' / 'sports' / 'img'
CHROME = next((c for c in [os.environ.get('CHROME'), shutil.which('chromium'), shutil.which('google-chrome'), r'C:\Program Files\Google\Chrome\Application\chrome.exe',
                           r'C:\Program Files (x86)\Google\Chrome\Application\chrome.exe'] if c and os.path.exists(c)), None)


def shoot(src):
    src = pathlib.Path(src).resolve()
    w, h = Image.open(src).size
    with tempfile.TemporaryDirectory(ignore_cleanup_errors=True) as t:
        page, png = pathlib.Path(t, 'p.html'), pathlib.Path(t, 'p.png')
        page.write_text(f'<!doctype html><meta charset="utf-8"><style>*{{margin:0}}body{{overflow:hidden}}img{{display:block;width:{w}px;height:{h}px}}</style>'
                        f'<img src="{html.escape(src.as_uri())}">', encoding='utf-8')
        subprocess.run([CHROME, '--headless=new', '--no-sandbox', '--disable-gpu', '--hide-scrollbars', '--force-device-scale-factor=1', '--force-color-profile=srgb',
                        '--no-first-run', f'--user-data-dir={t}/u', f'--window-size={w},{h}', f'--screenshot={png}', page.as_uri()],
                       check=True, timeout=60, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        shot = Image.open(png).convert('RGB')
        if shot.size != (w, h):
            raise RuntimeError(f'{src.name}: the screenshot is {shot.size}, not {(w, h)}')
        shot.save(OUT / f'{src.stem}.webp', quality=90, method=6)
        shot.resize((w // 2, h // 2), Image.LANCZOS).save(OUT / f'{src.stem}-s.webp', quality=86, method=6)
    return src.stem


if __name__ == '__main__':
    if len(sys.argv) < 2 or not CHROME:
        sys.exit(__doc__ if CHROME else 'Chrome or Chromium not found; set CHROME=/path/to/chrome.')
    only = set(sys.argv[2:])
    files = [f for f in sorted(glob.glob(os.path.join(sys.argv[1], '*.*'))) if f.endswith(('.jpg', '.png')) and (not only or pathlib.Path(f).stem in only)]
    OUT.mkdir(parents=True, exist_ok=True)
    with cf.ThreadPoolExecutor(4) as pool:
        done = list(pool.map(shoot, files))
    print(len(done), 'pictures,', round(sum(f.stat().st_size for f in OUT.glob('*.webp')) / 1e6, 1), 'MB in', OUT)
