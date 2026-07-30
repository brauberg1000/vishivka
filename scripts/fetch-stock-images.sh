#!/usr/bin/env bash
# Downloads royalty-free stock photos (Unsplash) and saves WebP to assets/images/.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
IMG="$ROOT/wp-content/themes/vishivka/assets/images"
IMG_MIRROR="$ROOT/assets/images"
PRODUCTS="$IMG/products"
GALLERY="$IMG/gallery"

mkdir -p "$PRODUCTS" "$GALLERY"

# Unsplash License: https://unsplash.com/license (free for commercial use)
declare -A URLS=(
  ["$IMG/hero"]="https://images.unsplash.com/photo-1617034640893-61c20ab17839?w=1600&q=80"
  ["$PRODUCTS/robe"]="https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=1200&q=80"
  ["$PRODUCTS/cap"]="https://images.unsplash.com/photo-1588854337238-466c8b5e2b94?w=1200&q=80"
  ["$PRODUCTS/tshirt"]="https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=1200&q=80"
  ["$PRODUCTS/apron"]="https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=1200&q=80"
  ["$PRODUCTS/chevron"]="https://images.unsplash.com/photo-1620799130408-07135f1f1a11?w=1200&q=80"
  ["$PRODUCTS/wholesale"]="https://images.unsplash.com/photo-1565084888279-aca607ecce0c?w=1200&q=80"
  ["$GALLERY/case-01"]="https://images.unsplash.com/photo-1594938298603-c8148c4dae35?w=1200&q=80"
  ["$GALLERY/case-02"]="https://images.unsplash.com/photo-1576566588028-4147f3842f27?w=1200&q=80"
  ["$GALLERY/case-03"]="https://images.unsplash.com/photo-1503342217505-b0a15ec3261c?w=1200&q=80"
  ["$GALLERY/case-04"]="https://images.unsplash.com/photo-1558171813-4c088753af8f?w=1200&q=80"
)

to_webp() {
  local src="$1"
  local dest="$2.webp"
  if command -v cwebp >/dev/null 2>&1; then
    cwebp -q 82 "$src" -o "$dest" >/dev/null 2>&1 && rm -f "$src" && return 0
  fi
  if command -v ffmpeg >/dev/null 2>&1; then
    ffmpeg -y -i "$src" -quality 82 "$dest" >/dev/null 2>&1 && rm -f "$src" && return 0
  fi
  if command -v python3 >/dev/null 2>&1; then
    python3 - "$src" "$dest" <<'PY'
import sys
from pathlib import Path
try:
    from PIL import Image
    im = Image.open(sys.argv[1]).convert("RGB")
    im.save(sys.argv[2], "WEBP", quality=82, method=4)
    Path(sys.argv[1]).unlink(missing_ok=True)
    sys.exit(0)
except Exception:
    sys.exit(1)
PY
    return $?
  fi
  mv "$src" "${dest%.webp}.jpg"
  echo "  (saved as JPG — install cwebp or Pillow for WebP)"
  return 0
}

download_one() {
  local base="$1"
  local url="$2"
  local out_webp="${base}.webp"
  local out_jpg="${base}.jpg"

  if [[ -f "$out_webp" || -f "$out_jpg" ]]; then
    echo "  skip $(basename "$base") (exists)"
    return 0
  fi

  local tmp
  tmp="$(mktemp).jpg"
  echo "  fetch $(basename "$base")..."
  if ! curl -fsSL -L "$url" -o "$tmp" --max-time 60; then
    rm -f "$tmp"
    echo "  FAILED $(basename "$base")" >&2
    return 1
  fi
  to_webp "$tmp" "$base"
  if [[ -d "$IMG_MIRROR" && "$IMG" != "$IMG_MIRROR" ]]; then
    rel="${base#$IMG/}"
    mkdir -p "$IMG_MIRROR/$(dirname "$rel")"
    for ext in webp jpg; do
      [[ -f "${base}.${ext}" ]] && cp "${base}.${ext}" "$IMG_MIRROR/${rel}.${ext}" 2>/dev/null || true
    done
  fi
}

echo "==> Fetching stock images to assets/images/"
failed=0
for path in "${!URLS[@]}"; do
  download_one "$path" "${URLS[$path]}" || failed=$((failed + 1))
done

if [[ "$failed" -gt 0 ]]; then
  echo "==> Download failed ($failed). Generating offline placeholders..."
  python3 "$ROOT/scripts/generate-placeholder-images.py"
fi

echo "==> Done."
