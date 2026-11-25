#!/usr/bin/env bash
# media1125 (D75): WebM ใหม่ของ Dragon-shaped incense tray (trail Dragon) -> media/out/objects-1125/dragon + entry `drive-1125/*` ใน content/media-manifest.json
# ใช้: bash scripts/media/encode-1125-dragon.sh   env: FORCE=1 LIMIT_BYTES
# ต้องมี content/media-manifest.json เดิม · HEVC-alpha ไม่ถูกสร้างใหม่ถ้ามีอยู่แล้ว (videotoolbox ไม่ deterministic ระดับไบต์)
set -euo pipefail
HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO="$(cd "$HERE/../.." && pwd)"
UNESCO="${UNESCO_ROOT:-$(cd "$REPO/../.." 2>/dev/null && pwd)}"
[ -d "$UNESCO/media/src" ] || UNESCO="$(cd "$REPO/.." && pwd)"
SRC="${MEDIA_SRC_1125:-$UNESCO/media/src/2026-11-25}"
OUT="${MEDIA_OUT:-$UNESCO/media/out}"
command -v ffmpeg ffprobe cwebp python3 >/dev/null
[ -d "$SRC" ] || { echo "ไม่พบต้นฉบับ: $SRC (บล็อก O-5)"; exit 1; }
[ -f "$REPO/content/media-manifest.json" ] || { echo "ไม่พบ content/media-manifest.json — รัน encode.sh ก่อน"; exit 1; }
python3 -I "$HERE/dragon_1125.py" "$SRC" "$OUT" "$REPO/content/media-manifest.json"
