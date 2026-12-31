"""Generator aset brand Pawgress: logo, favicon, ikon PWA, dan maskot Wabul.
Semua gambar dibangun dari grid pixel 16x16 supaya tajam di ukuran apa pun.
Jalankan: python build_brand_assets.py <folder_output>
"""
import io
import os
import struct
import sys

from PIL import Image, ImageDraw

OUT = sys.argv[1] if len(sys.argv) > 1 else "brand"
os.makedirs(os.path.join(OUT, "wabul"), exist_ok=True)

COL = {
    "K": "#1a0f30",  # outline
    "W": "#c9a7ff",  # bulu Wabul (lavender)
    "P": "#ff6ec7",  # pink
    "G": "#ffe66d",  # kuning krem
    "T": "#8be9fd",  # air mata
}
BG = "#2b1b4a"

BASE = [
    "................",
    "..KK........KK..",
    ".KPPK......KPPK.",
    ".KPWWK....KWWPK.",
    ".KWWWWKKKKWWWWK.",
    ".KWWWWWWWWWWWWK.",
    ".KWWWWWWWWWWWWK.",
    ".KWWWWWWWWWWWWK.",
    ".KWPPWWWWWWPPWK.",
    ".KWWWWWPPWWWWWK.",
    ".KWWWWWWWWWWWWK.",
    ".KWWWWWWWWWWWWK.",
    "..KWWWWWWWWWWK..",
    "...KKKKKKKKKK...",
    "................",
    "................",
]

# (baris, [kolom], warna)
MOODS = {
    "happy": [(6, [4, 11], "K"), (7, [3, 5, 10, 12], "K"), (10, [6, 9], "K"), (11, [7, 8], "K")],
    "focus": [(5, [3, 4, 11, 12], "K"), (6, [4, 11], "K"), (7, [4, 11], "K"), (11, [7, 8], "K")],
    "excited": [
        (6, [4, 11], "K"), (7, [4, 11], "K"),
        (10, [6, 7, 8, 9], "K"), (11, [7, 8], "K"),
        (5, [0, 15], "G"), (2, [7, 8], "G"),
    ],
    "sleepy": [(7, [3, 4, 5, 10, 11, 12], "K"), (11, [7, 8], "K")],
    "sad": [
        (6, [4, 11], "K"), (7, [4, 11], "K"), (8, [4], "T"),
        (10, [7, 8], "K"), (11, [6, 9], "K"),
    ],
}


def mood_grid(name):
    g = [list(r) for r in BASE]
    for row, cols, ch in MOODS[name]:
        for c in cols:
            g[row][c] = ch
    return ["".join(r) for r in g]


# Font piksel 5x7 untuk wordmark
GLYPHS = {
    "P": ["11110", "10001", "10001", "11110", "10000", "10000", "10000"],
    "A": ["01110", "10001", "10001", "11111", "10001", "10001", "10001"],
    "W": ["10001", "10001", "10001", "10101", "10101", "11011", "10001"],
    "G": ["01110", "10001", "10000", "10111", "10001", "10001", "01111"],
    "R": ["11110", "10001", "10001", "11110", "10100", "10010", "10001"],
    "E": ["11111", "10000", "10000", "11110", "10000", "10000", "11111"],
    "S": ["01111", "10000", "10000", "01110", "00001", "00001", "11110"],
}


def blank(w, h):
    return [[None] * w for _ in range(h)]


def paste(canvas, rows, ox, oy):
    for y, row in enumerate(rows):
        for x, ch in enumerate(row):
            if ch != ".":
                canvas[oy + y][ox + x] = COL[ch]


def wordmark(canvas, text, ox, oy, scale=2, color=COL["P"], shadow=COL["K"]):
    for layer, (dx, dy, c) in enumerate([(1, 1, shadow), (0, 0, color)]):
        x = ox
        for letter in text:
            for gy, line in enumerate(GLYPHS[letter]):
                for gx, bit in enumerate(line):
                    if bit == "1":
                        for sy in range(scale):
                            for sx in range(scale):
                                canvas[oy + gy * scale + sy + dy][x + gx * scale + sx + dx] = c
            x += (5 + 1) * scale


def to_svg(canvas, unit, path, bg=None):
    h, w = len(canvas), len(canvas[0])
    parts = [
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}" '
        f'width="{w * unit}" height="{h * unit}" shape-rendering="crispEdges">'
    ]
    if bg:
        parts.append(f'<rect width="{w}" height="{h}" fill="{bg}"/>')
    for y in range(h):
        x = 0
        while x < w:
            c = canvas[y][x]
            if c is None:
                x += 1
                continue
            x2 = x
            while x2 < w and canvas[y][x2] == c:
                x2 += 1
            parts.append(f'<rect x="{x}" y="{y}" width="{x2 - x}" height="1" fill="{c}"/>')
            x = x2
    parts.append("</svg>")
    with open(path, "w") as f:
        f.write("".join(parts))


def to_img(canvas, unit, bg=None, pad=0, size=None, dy=0):
    h, w = len(canvas), len(canvas[0])
    iw, ih = (size, size) if size else (w * unit + pad * 2, h * unit + pad * 2)
    img = Image.new("RGBA", (iw, ih), bg if bg else (0, 0, 0, 0))
    d = ImageDraw.Draw(img)
    ox = (iw - w * unit) // 2
    oy = (ih - h * unit) // 2 + dy * unit
    for y in range(h):
        for x in range(w):
            c = canvas[y][x]
            if c:
                d.rectangle(
                    [ox + x * unit, oy + y * unit, ox + (x + 1) * unit - 1, oy + (y + 1) * unit - 1],
                    fill=c,
                )
    return img


def cat_canvas(name="happy"):
    c = blank(16, 16)
    paste(c, mood_grid(name), 0, 0)
    return c


# --- Maskot Wabul per ekspresi ---
for name in MOODS:
    to_svg(cat_canvas(name), 16, os.path.join(OUT, "wabul", f"wabul-{name}.svg"))

# Lembar pratinjau ekspresi
names = list(MOODS)
unit, gap = 10, 24
sheet = Image.new("RGBA", (len(names) * (16 * unit + gap) + gap, 16 * unit + 70), BG)
sd = ImageDraw.Draw(sheet)
for i, n in enumerate(names):
    x0 = gap + i * (16 * unit + gap)
    sheet.paste(to_img(cat_canvas(n), unit), (x0, 20), to_img(cat_canvas(n), unit))
    sd.text((x0 + 40, 16 * unit + 36), n, fill="#fff5fb")
sheet.save(os.path.join(OUT, "wabul-moods.png"))

# --- Logo utama (kepala Wabul + wordmark) ---
W, H = 16 + 4 + 94 + 1, 16
logo = blank(W, H)
paste(logo, mood_grid("happy"), 0, 0)
wordmark(logo, "PAWGRESS", 20, 1)
to_svg(logo, 6, os.path.join(OUT, "logo-pawgress.svg"))
to_img(logo, 8).save(os.path.join(OUT, "logo-pawgress.png"))
to_img(logo, 8, bg=BG, pad=40).save(os.path.join(OUT, "logo-pawgress-on-dark.png"))

# --- Ikon (kepala saja) ---
to_svg(cat_canvas("happy"), 16, os.path.join(OUT, "logo-icon.svg"))

# --- Favicon ---
tile = blank(16, 16)
for y in range(16):
    for x in range(16):
        tile[y][x] = BG
paste(tile, mood_grid("happy"), 0, 1)
tile = [[(c if c else BG) for c in row] for row in tile]
# tile sudah memuat latar; tumpuk kucing di atas latar
tile2 = [[BG] * 16 for _ in range(16)]
cat = cat_canvas("happy")
for y in range(15):
    for x in range(16):
        if cat[y][x]:
            tile2[y + 1][x] = cat[y][x]
to_svg(tile2, 16, os.path.join(OUT, "favicon.svg"))


def png_bytes(img):
    b = io.BytesIO()
    img.save(b, "PNG")
    return b.getvalue()


fav = {s: to_img(tile2, s // 16) for s in (16, 32, 48)}
fav[16].save(os.path.join(OUT, "favicon-16.png"))
fav[32].save(os.path.join(OUT, "favicon-32.png"))

# ICO dengan PNG tertanam (tanpa resampling, tetap tajam)
pngs = [(s, png_bytes(fav[s])) for s in (16, 32, 48)]
header = struct.pack("<HHH", 0, 1, len(pngs))
offset = 6 + 16 * len(pngs)
entries, blobs = b"", b""
for s, data in pngs:
    entries += struct.pack("<BBBBHHII", s % 256, s % 256, 0, 0, 1, 32, len(data), offset)
    blobs += data
    offset += len(data)
with open(os.path.join(OUT, "favicon.ico"), "wb") as f:
    f.write(header + entries + blobs)

# Ikon layar utama / PWA (manifest utama berada di public/manifest.webmanifest)
for size, unit_ in ((180, 9), (192, 10), (512, 24)):
    name = "apple-touch-icon.png" if size == 180 else f"icon-{size}.png"
    to_img(tile2, unit_, bg=BG, size=size).save(os.path.join(OUT, name))

# --- Aset PWA (Fase 6) ---
# Ikon maskable: kucing mengisi sekitar 56% sisi agar aman dari pemotongan bentuk adaptif
to_img(tile2, 18, bg=BG, size=512).save(os.path.join(OUT, "icon-maskable-512.png"))

# Ikon badge notifikasi Android: siluet putih di latar transparan (hanya alfa yang dipakai)
grid = mood_grid("happy")
badge = blank(16, 16)
for y in range(16):
    for x in range(16):
        ch = grid[y][x]
        if ch == ".":
            continue
        if 5 <= y <= 11 and 2 <= x <= 13 and ch in "KP":
            continue  # mata, hidung, mulut, pipi menjadi lubang transparan
        badge[y][x] = "#ffffff"
to_img(badge, 6).save(os.path.join(OUT, "badge-96.png"))

print("selesai:", sorted(os.listdir(OUT)))
