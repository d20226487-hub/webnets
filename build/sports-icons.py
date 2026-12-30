"""Draws the sports library's icons: brands/sports/icons.json (used by lib/sports.php). Needs shapely.

One drawing per sport on a 24 x 24 grid: body (closed shapes), line (strokes), dot (small solid shapes). The outline and
rounded families use it as it is; for the filled family the strokes and dots inside the body are cut out of it.
Paths use absolute M L Q C Z only.
    python build/sports-icons.py
"""
import json, math, os, re
from shapely.geometry import LineString, Polygon
from shapely.ops import unary_union


def circle(x, y, r, ry=None, turn=0):
    ry = ry or r
    k, a = 0.5523, math.radians(turn)
    pts = [(r, 0), (r, k * ry), (k * r, ry), (0, ry), (-k * r, ry), (-r, k * ry), (-r, 0), (-r, -k * ry), (-k * r, -ry), (0, -ry), (k * r, -ry), (r, -k * ry), (r, 0)]
    p = [(x + u * math.cos(a) - v * math.sin(a), y + u * math.sin(a) + v * math.cos(a)) for u, v in pts]
    f = lambda q: f'{q[0]:.2f} {q[1]:.2f}'
    return 'M' + f(p[0]) + ''.join('C' + ' '.join(f(q) for q in p[i:i + 3]) for i in (1, 4, 7, 10)) + 'Z'


def turned(path, times, x=12, y=12):
    out = []
    for i in range(times):
        a = 2 * math.pi * i / times
        out.append(re.sub(r'(-?[\d.]+) (-?[\d.]+)', lambda m: '%.2f %.2f' % (
            x + (float(m[1]) - x) * math.cos(a) - (float(m[2]) - y) * math.sin(a), y + (float(m[1]) - x) * math.sin(a) + (float(m[2]) - y) * math.cos(a)), path))
    return out


def rect(x, y, w, h):
    return f'M{x} {y}L{x + w} {y}L{x + w} {y + h}L{x} {y + h}Z'


BALL = circle(12, 12, 9)
OCT = 'M8.3 3L15.7 3L21 8.3L21 15.7L15.7 21L8.3 21L3 15.7L3 8.3Z'
ICONS = {
    'football': dict(body=[BALL], line=turned('M12 8.4L12 3.2', 5) + turned('M8.6 3.7L12 5.6L15.4 3.7', 5), dot=['M12 8.2L15.6 10.8L14.2 15L9.8 15L8.4 10.8Z']),
    'tennis': dict(body=[circle(14.2, 9.4, 5.2, 6.6, 45)], line=['M9.7 13.9L4 19.8', 'M10.6 8.2L15.6 13.2', 'M13 5.6L18.1 10.7', 'M17.4 7.8L12.4 12.8', 'M15.2 5L10 10.2'], dot=[circle(18.8, 18.6, 1.9)]),
    'basketball': dict(body=[BALL], line=['M12 3L12 21', 'M3 12L21 12', 'M5.8 5.6Q11 12 5.8 18.4', 'M18.2 5.6Q13 12 18.2 18.4']),
    'ice-hockey': dict(body=[circle(6.8, 18.4, 3.6, 1.9)], line=['M7.5 3L14 16.8Q14.8 18.6 16.6 18.6L20.8 18.6']),
    'volleyball': dict(body=[BALL], line=turned('M12 12Q11 6.6 16.8 4.4', 3) + turned('M8.4 10Q7 6 9.8 3.4', 3)),
    'table-tennis': dict(body=['M4.6 13.4C1.8 9.6 3.4 5 7.4 3.6C11.6 2.2 16 4.8 16.6 9C16.9 11.4 16 13.4 14.4 14.8L9.6 16.4Z'], line=['M12.4 15.6L16.4 20.8', 'M6 14.2L15.4 11.2'], dot=[circle(19.4, 15, 1.9)]),
    'mma': dict(body=['M5 9.4Q5 7.6 6.8 7.6L17 7.2Q19.4 7.2 19.4 9.6L19.4 13.4Q19.4 15.4 17.6 16.6L17.6 20.6L7.6 20.6L7.6 16.6Q5 15.4 5 12.6Z'], line=['M8.6 7.6L8.6 11.6', 'M12.2 7.6L12.2 11.6', 'M15.8 7.4L15.8 11.6', 'M5 11.8L13.4 11.8Q15.2 12 14.8 13.6Q14.4 14.8 12.6 14.8L10.4 14.8', 'M7.6 17.8L17.6 17.8', 'M8 4.4L7.4 3', 'M12.2 4.2L12.2 2.6', 'M16.4 4.2L17 2.8']),
    'boxing': dict(body=['M7.6 16.4L7.6 14.4Q3.6 13.8 3.6 10.6Q3.6 7.8 6.4 7.8L7.6 7.8Q8.2 3.2 13.2 3.2Q19.6 3.2 19.6 9.4Q19.6 13.4 17.4 16.4Z', 'M7.6 16.4L17.4 16.4L17.4 20.8L7.6 20.8Z'], line=['M7.6 7.8Q7.6 10.8 11.4 10.8', 'M7.6 16.4L17.4 16.4']),
    'esports': dict(body=['M7.4 6.6L16.6 6.6C19.6 6.6 20.6 9 21.4 13.4C22 16.8 21 18.6 19.2 18.6C17.4 18.6 16.6 16.8 15.2 15.4L8.8 15.4C7.4 16.8 6.6 18.6 4.8 18.6C3 18.6 2 16.8 2.6 13.4C3.4 9 4.4 6.6 7.4 6.6Z'], line=['M8.2 9.2L8.2 12.8', 'M6.4 11L10 11'], dot=[circle(15.2, 12.2, 1), circle(17.4, 9.9, 1)]),
    'cricket': dict(body=['M10.4 9.4L14.6 13.6L7.4 20.8Q5.8 21.6 4.2 20Q2.6 18.4 3.2 16.6Z'], line=['M12.6 11.4L20 4'], dot=[circle(18.6, 17.8, 2.3)]),
    'baseball': dict(body=[BALL], line=['M7 4.6Q12 12 7 19.4', 'M17 4.6Q12 12 17 19.4', 'M7.4 8.8L10.4 7.6', 'M8.2 12L11 12', 'M7.4 15.2L10.4 16.4', 'M16.6 8.8L13.6 7.6', 'M15.8 12L13 12', 'M16.6 15.2L13.6 16.4']),
    'american-football': dict(body=['M4.2 19.8C2.4 11 11 2.4 19.8 4.2C21.6 13 13 21.6 4.2 19.8Z'], line=['M8.8 15.2L15.2 8.8', 'M9.4 12.4L11.6 14.6', 'M12.4 9.4L14.6 11.6', 'M4.4 14.6L9.4 19.6', 'M14.6 4.4L19.6 9.4']),
    'handball': dict(body=[circle(9.6, 6.2, 2.2), circle(18.6, 4.8, 2.3)], line=['M9.8 10.8L10.8 15.4L7 21', 'M10.8 15.4L15.4 17L16.6 21', 'M9.8 10.8L14.8 11.2L17 8.4', 'M9.8 10.8L5.2 12.4L4.4 15.6']),
    'rugby': dict(body=[circle(12, 7.4, 4.1, 2.7, -40)], line=['M4.5 3L4.5 21', 'M19.5 3L19.5 21', 'M4.5 14L19.5 14', 'M10.6 8.6L13.4 6.2']),
    'futsal': dict(body=[circle(12, 15.8, 5)], line=['M2.8 19.6L2.8 4.4L21.2 4.4L21.2 19.6', 'M7.4 4.4L7.4 9.4', 'M12 4.4L12 8.4', 'M16.6 4.4L16.6 9.4', 'M2.8 9L7.4 9', 'M16.6 9L21.2 9'], dot=['M12 13.4L14.3 15.1L13.4 17.8L10.6 17.8L9.7 15.1Z']),
    'horse-racing': dict(body=['M5 20.6C0.8 12 4 3.2 12 3.2C20 3.2 23.2 12 19 20.6L14.6 20.6C17.8 14.4 16.8 7.8 12 7.8C7.2 7.8 6.2 14.4 9.4 20.6Z'], dot=[circle(5.2, 12.2, .75), circle(6.6, 17, .75), circle(7.2, 7.4, .75), circle(12, 5.5, .75), circle(16.8, 7.4, .75), circle(18.8, 12.2, .75), circle(17.4, 17, .75)]),
    'formula-1': dict(body=['M6 4L20.4 4L20.4 14.8L6 14.8Z'], line=['M4 3L4 21'], dot=[rect(6, 4, 3.6, 3.6), rect(13.2, 4, 3.6, 3.6), rect(9.6, 7.6, 3.6, 3.6), rect(16.8, 7.6, 3.6, 3.6), rect(6, 11.2, 3.6, 3.6), rect(13.2, 11.2, 3.6, 3.6)]),
    'darts': dict(body=[circle(10.8, 13.2, 8)], line=[circle(10.8, 13.2, 4.2), 'M10.8 13.2L18.2 5.8', 'M18.2 5.8L18.4 2.8', 'M18.2 5.8L21.2 5.6']),
    'badminton': dict(body=['M9 15.4L5 5L8.8 6.4L12 3.2L15.2 6.4L19 5L15 15.4Z', 'M9 15.4L15 15.4L15 17.6Q15 20.8 12 20.8Q9 20.8 9 17.6Z'], line=['M12 3.4L12 15.4', 'M8.8 6.4L10.6 15.4', 'M15.2 6.4L13.4 15.4', 'M9 15.4L15 15.4', 'M6.8 10L17.2 10']),
    'aussie-rules': dict(body=[circle(12, 14.6, 2.5, 3.8)], line=['M3.4 9L3.4 21', 'M8 3L8 21', 'M16 3L16 21', 'M20.6 9L20.6 21', 'M12 13.2L12 16']),
}


def points(path):
    out, cur = [], None
    for c, args in re.findall(r'([MLQCZ])([^MLQCZ]*)', path):
        n = [float(v) for v in args.split()]
        p = list(zip(n[::2], n[1::2]))
        if c in 'ML':
            out += p
        elif c == 'Q':
            a, (b, d) = out[-1], p
            out += [tuple((1 - t) ** 2 * a[i] + 2 * t * (1 - t) * b[i] + t * t * d[i] for i in (0, 1)) for t in [k / 10 for k in range(1, 11)]]
        elif c == 'C':
            a, (b, e, d) = out[-1], p
            out += [tuple((1 - t) ** 3 * a[i] + 3 * t * (1 - t) ** 2 * b[i] + 3 * t * t * (1 - t) * e[i] + t ** 3 * d[i] for i in (0, 1)) for t in [k / 12 for k in range(1, 13)]]
        elif c == 'Z':
            out.append(out[0])
    return out


def solid(ic):
    body = unary_union([Polygon(points(p)).buffer(0) for p in ic.get('body', [])]).buffer(.6)
    line = ic.get('line', [])
    dots = unary_union([Polygon(points(p)).buffer(0) for p in ic.get('dot', [])])
    cuts = unary_union([LineString(points(p)).buffer(.6, cap_style='round') for p in line]) if line else Polygon()
    thick = unary_union([LineString(points(p)).buffer(1.25, cap_style='flat', join_style='round') for p in line]) if line else Polygon()
    inside = body.difference(cuts).difference(dots)
    gap = body.buffer(.9)
    out = unary_union([inside, thick.difference(gap), dots.difference(gap)])
    d = ''
    for g in getattr(out, 'geoms', [out]):
        if g.area < .25:
            continue
        g = g.simplify(.07)
        for ring in [g.exterior, *g.interiors]:
            if Polygon(ring).area < .12:
                continue
            d += 'M' + 'L'.join(f'{x:.1f} {y:.1f}'.replace('.0 ', ' ').removesuffix('.0') for x, y in list(ring.coords)[:-1]) + 'Z'
    return d


root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
rows = []
for name, ic in ICONS.items():
    rows.append(f'  {json.dumps(name)}: ' + json.dumps({k: ''.join(ic.get(k, [])) for k in ('body', 'line', 'dot')} | {'solid': solid(ic)}))
with open(f'{root}/brands/sports/icons.json', 'w', encoding='utf8', newline='\n') as f:
    f.write('{\n' + ',\n'.join(rows) + '\n}\n')
print(len(rows), 'icons,', os.path.getsize(f'{root}/brands/sports/icons.json'), 'bytes')
