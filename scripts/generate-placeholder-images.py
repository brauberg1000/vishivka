#!/usr/bin/env python3
"""Generate premium dark placeholder WebP images (offline fallback)."""
from __future__ import annotations

import math
import struct
import zlib
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
IMG = ROOT / "wp-content" / "themes" / "vishivka" / "assets" / "images"
# Also mirror to repo assets/images for docs/scripts
IMG_MIRROR = ROOT / "assets" / "images"

PALETTES = {
    "hero": ((12, 15, 20), (201, 162, 39), "Atelier"),
    "robe": ((26, 32, 48), (180, 140, 90), "Халат"),
    "cap": ((20, 28, 42), (201, 162, 39), "Кепка"),
    "tshirt": ((18, 24, 36), (160, 170, 190), "Футболка"),
    "apron": ((28, 22, 18), (201, 120, 60), "Фартук"),
    "chevron": ((22, 26, 34), (201, 162, 39), "Шеврон"),
    "wholesale": ((14, 18, 26), (120, 140, 180), "Опт"),
    "case-01": ((24, 20, 32), (201, 162, 39), "Работа 1"),
    "case-02": ((18, 28, 32), (140, 180, 200), "Работа 2"),
    "case-03": ((30, 24, 20), (220, 180, 100), "Работа 3"),
    "case-04": ((16, 22, 30), (180, 160, 120), "Работа 4"),
}


def png_rgb(path: Path, w: int, h: int, pixel_fn) -> None:
    raw = bytearray()
    for y in range(h):
        raw.append(0)
        for x in range(w):
            raw.extend(pixel_fn(x, y, w, h))

    def chunk(tag: bytes, data: bytes) -> bytes:
        return struct.pack(">I", len(data)) + tag + data + struct.pack(">I", zlib.crc32(tag + data) & 0xFFFFFFFF)

    ihdr = struct.pack(">IIBBBBB", w, h, 8, 2, 0, 0, 0)
    comp = zlib.compress(bytes(raw), 9)
    png = b"\x89PNG\r\n\x1a\n" + chunk(b"IHDR", ihdr) + chunk(b"IDAT", comp) + chunk(b"IEND", b"")
    path.write_bytes(png)


def make_pixel(bg, accent, label):
    def pixel(x, y, w, h):
        # vignette + diagonal gold wash
        nx, ny = x / max(w - 1, 1), y / max(h - 1, 1)
        vign = 1.0 - 0.55 * ((nx - 0.5) ** 2 + (ny - 0.5) ** 2) * 2
        wave = 0.08 * math.sin(nx * 12 + ny * 8)
        mix = max(0, min(1, 0.35 + 0.35 * (1 - ny) + wave))
        r = int(bg[0] * (1 - mix) + accent[0] * mix * vign)
        g = int(bg[1] * (1 - mix) + accent[1] * mix * vign)
        b = int(bg[2] * (1 - mix) + accent[2] * mix * vign)
        # subtle noise
        n = ((x * 13 + y * 7) % 17) / 17.0 - 0.5
        r = max(0, min(255, r + int(n * 8)))
        g = max(0, min(255, g + int(n * 8)))
        b = max(0, min(255, b + int(n * 8)))
        return (r, g, b)

    return pixel


def save_webp_from_png(png_path: Path, webp_path: Path) -> bool:
    try:
        from PIL import Image

        im = Image.open(png_path).convert("RGB")
        im.save(webp_path, "WEBP", quality=85, method=4)
        png_path.unlink(missing_ok=True)
        return True
    except ImportError:
        return False


def render(name: str, w: int, h: int, out: Path) -> None:
    if out.exists():
        print(f"skip {out.name}")
        return
    bg, accent, _ = PALETTES[name]
    tmp = out.with_suffix(".png")
    png_rgb(tmp, w, h, make_pixel(bg, accent, _))
    if save_webp_from_png(tmp, out):
        print(f"webp {out}")
    else:
        out = out.with_suffix(".jpg")
        tmp.rename(out.with_suffix(".jpg") if tmp.exists() else out)
        print(f"jpg  {out}")


def main() -> None:
    for base in (IMG, IMG_MIRROR):
        (base / "products").mkdir(parents=True, exist_ok=True)
        (base / "gallery").mkdir(parents=True, exist_ok=True)

    targets = [IMG]
    if IMG_MIRROR != IMG:
        targets.append(IMG_MIRROR)

    def all_targets(path: Path) -> list[Path]:
        rel = path.relative_to(IMG)
        return [IMG / rel] + ([IMG_MIRROR / rel] if IMG_MIRROR != IMG else [])

    def render_all(name: str, w: int, h: int, rel: Path) -> None:
        primary = IMG / rel
        if primary.exists() or primary.with_suffix(".jpg").exists():
            print(f"skip {rel}")
            return
        bg, accent, _ = PALETTES[name]
        tmp = primary.with_suffix(".png")
        png_rgb(tmp, w, h, make_pixel(bg, accent, _))
        if save_webp_from_png(tmp, primary.with_suffix(".webp")):
            print(f"webp {rel}")
            src = primary.with_suffix(".webp")
        else:
            src = primary.with_suffix(".jpg")
            tmp.rename(src)
            print(f"jpg  {rel}")
        if IMG_MIRROR != IMG:
            import shutil
            mirror = IMG_MIRROR / rel
            mirror.parent.mkdir(parents=True, exist_ok=True)
            shutil.copy2(src, mirror.with_suffix(src.suffix))

    render_all("hero", 1280, 800, Path("hero.webp"))
    for slug in ("robe", "cap", "tshirt", "apron", "chevron", "wholesale"):
        render_all(slug, 800, 600, Path("products") / f"{slug}.webp")
    for i in range(1, 5):
        render_all(f"case-0{i}", 800, 800, Path("gallery") / f"case-0{i}.webp")

    print("Done.")


if __name__ == "__main__":
    main()
