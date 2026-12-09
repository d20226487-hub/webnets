"""Layout audit of generated sites: what a visitor sees as broken, at phone, tablet and desktop width.

  python3 generator/layout.py <site id> [<site id> ...]      (--keep leaves _layout.html in the site for a browser)

One headless Chromium per site opens a small page next to the site's pages (_layout.html) that loads one page of each
layout in frames at 375, 768 and 1280 px and runs generator/layout.js on them: text sticking out of its card, cut text
and buttons, text under another element, sideways scrolling, fixed bars partly off the screen. Pages with the same
blocks share a layout, so one of them stands for all (the page list comes from the page's sx-devdata).
Prints one JSON line: {site id: {"issues": [...], "pages": [files checked], "ms": time}}; a site whose browser failed
has "error". Needs Chrome or Chromium (CHROME=/path/to/chrome, else the usual locations); no Python packages.
"""
import json, os, re, shutil, subprocess, sys, tempfile, time

root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from visual import find_chrome  # noqa: E402

SIZES = [['p', 375, 667], ['t', 768, 1024], ['d', 1280, 800]]
PARALLEL = max(1, int(os.environ.get('GEN_SHOT_PARALLEL') or 2))  # browsers at once, shared with the screenshots' setting
MAX_PAGES = 6  # layouts checked per site
TIMEOUT = 120


def pages_of(site_dir):
    """One page of each layout: index.html first, then the first page of every other set of blocks."""
    index = os.path.join(site_dir, 'index.html')
    files = sorted(f for f in os.listdir(site_dir) if f.endswith('.html') and not f.startswith('_'))
    try:
        html = open(index, encoding='utf-8').read()
        dev = json.loads(re.search(r'<script type="application/json" id="sx-devdata">(.*?)</script>', html, re.S).group(1))
        seen, out = set(), []
        for p in sorted(dev.get('pages') or [], key=lambda p: p.get('f') != 'index.html'):
            f, sig = p.get('f'), tuple(p.get('b') or [])
            if f in files and sig not in seen:
                seen.add(sig)
                out.append(f)
        if out:
            return out[:MAX_PAGES]
    except Exception:
        pass
    return (['index.html'] + [f for f in files if f != 'index.html'])[:MAX_PAGES] if 'index.html' in files else files[:MAX_PAGES]


def harness(site_dir, pages):
    js = open(os.path.join(os.path.dirname(os.path.abspath(__file__)), 'layout.js'), encoding='utf-8').read()
    cfg = json.dumps({'pages': pages, 'sizes': SIZES})
    path = os.path.join(site_dir, '_layout.html')
    open(path, 'w', encoding='utf-8').write('<!doctype html><html><head><meta charset="utf-8"></head><body style="margin:0">'
                                            '<pre id="out"></pre><script>window.LAYOUT=' + cfg + ';</script><script>' + js.replace('</script', '<\\/script') + '</script></body></html>')
    return path


def main(args):
    keep = '--keep' in args
    ids = [a for a in args if not a.startswith('--')]
    chrome = find_chrome()
    work = tempfile.mkdtemp(prefix='glay-')
    jobs, result = [], {}
    for sid in ids:
        site_dir = os.path.join(root, 'dist', 'generated', sid)
        if not os.path.isfile(os.path.join(site_dir, 'index.html')):
            continue
        pages = pages_of(site_dir)
        src = harness(site_dir, pages)
        cmd = [chrome, '--headless=new', '--no-sandbox', '--disable-dev-shm-usage', '--disable-gpu', '--hide-scrollbars', '--no-first-run',
               '--user-data-dir=' + os.path.join(work, 'p-' + sid), '--allow-file-access-from-files', '--virtual-time-budget=600000',
               '--window-size=1400,1100', '--dump-dom', 'file://' + src.replace('\\', '/')]
        jobs.append((sid, pages, src, cmd))
    running = []

    def finish(item):
        sid, pages, src, p, t0, outf = item
        try:
            p.wait(timeout=max(1, TIMEOUT - (time.time() - t0)))
        except subprocess.TimeoutExpired:
            p.kill()
            p.wait()
        outf.seek(0)
        dom = outf.read().decode('utf-8', 'replace')
        outf.close()
        m = re.search(r'<pre id="out"[^>]*data-done="1"[^>]*>(.*?)</pre>', dom, re.S) or re.search(r'<pre id="out" data-done="1">(.*?)</pre>', dom, re.S)
        ms = int((time.time() - t0) * 1000)
        if not m:
            result[sid] = {'error': 'The layout check did not finish.', 'pages': pages, 'ms': ms}
        else:
            raw = m.group(1).replace('&lt;', '<').replace('&gt;', '>').replace('&quot;', '"').replace('&#39;', "'").replace('&amp;', '&')
            try:
                result[sid] = {'issues': json.loads(raw), 'pages': pages, 'ms': ms}
            except ValueError:
                result[sid] = {'error': 'The layout check gave no result.', 'pages': pages, 'ms': ms}
        if not keep and os.path.exists(src):
            os.remove(src)

    for sid, pages, src, cmd in jobs:
        if len(running) >= PARALLEL:
            finish(running.pop(0))
        outf = tempfile.TemporaryFile(dir=work)
        running.append((sid, pages, src, subprocess.Popen(cmd, stdout=outf, stderr=subprocess.DEVNULL), time.time(), outf))
    for item in running:
        finish(item)
    shutil.rmtree(work, ignore_errors=True)
    print(json.dumps(result, ensure_ascii=False))


if __name__ == '__main__':
    main(sys.argv[1:])
