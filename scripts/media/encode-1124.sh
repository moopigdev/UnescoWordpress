#!/usr/bin/env bash
# media1124: WebM 2 (Sulang · Buffalo-shaped water container) + Passport GIF + STL/PDF/PNG ของ Zone 5
#   -> media/out/{objects-1124,zone5} + เพิ่ม/แทน entry `drive-1124/*` ใน content/media-manifest.json (entry อื่นไม่เปลี่ยนไบต์)
# ใช้: bash scripts/media/encode-1124.sh   env: FORCE=1 LIMIT_BYTES GIF_W (ดู zone5_1124.py)
# ต้องมี content/media-manifest.json เดิม (จาก encode.sh/encode-1117.sh) · HEVC-alpha ไม่ถูกสร้างใหม่ถ้ามีอยู่แล้ว (videotoolbox ไม่ deterministic ระดับไบต์)
set -euo pipefail
HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO="$(cd "$HERE/../.." && pwd)"
UNESCO="${UNESCO_ROOT:-$(cd "$REPO/../.." 2>/dev/null && pwd)}"
[ -d "$UNESCO/media/src" ] || UNESCO="$(cd "$REPO/.." && pwd)"
SRC="${MEDIA_SRC_1124:-$UNESCO/media/src/2026-11-24}"
OUT="${MEDIA_OUT:-$UNESCO/media/out}"
command -v ffmpeg ffprobe cwebp gif2webp webpmux python3 >/dev/null
[ -d "$SRC" ] || { echo "ไม่พบต้นฉบับ: $SRC (บล็อก O-5)"; exit 1; }
[ -f "$REPO/content/media-manifest.json" ] || { echo "ไม่พบ content/media-manifest.json — รัน encode.sh ก่อน"; exit 1; }
python3 -I "$HERE/zone5_1124.py" "$SRC" "$OUT" "$REPO/content/media-manifest.json"
