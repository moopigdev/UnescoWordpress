#!/usr/bin/env bash
# trailvideo (D80): วิดีโอใต้แถวรูปของ trail Garuda -> media/out/trails-1126/garuda/ada-guna-museum-1080p.mp4 + poster .webp + entry `drive-1126/garuda/*` ใน content/media-manifest.json
# 1080p 30fps H.264 high yuv420p + AAC 128k · 2-pass ที่ VBITRATE (default 3500k -> ~90MB สำหรับ 3:18) · faststart
# ใช้: bash scripts/media/encode-1126-trailvideo.sh   env: FORCE=1 (encode ใหม่) VBITRATE=3500k POSTER_SEC=4.5
# ต้นฉบับอ่านอย่างเดียว (ไม่รันอะไรจากในนั้น) · scratch ใต้ mktemp (ลบเมื่อจบ)
set -euo pipefail
HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO="$(cd "$HERE/../.." && pwd)"
UNESCO="${UNESCO_ROOT:-$(cd "$REPO/../.." 2>/dev/null && pwd)}"
[ -d "$UNESCO/media/src" ] || UNESCO="$(cd "$REPO/.." && pwd)"
SRC="${MEDIA_SRC_1126:-$UNESCO/media/src/2026-11-26/Ada Guna Museum.mp4}"
OUTDIR="${MEDIA_OUT:-$UNESCO/media/out}/trails-1126/garuda"
BASE="ada-guna-museum-1080p"
VBITRATE="${VBITRATE:-3500k}"
POSTER_SEC="${POSTER_SEC:-4.5}"   # เฟรม title card "ADA GUNA MUSEUM" เต็ม (0-1s มืด · 1.5-6s ชื่อชัด)
command -v ffmpeg ffprobe cwebp python3 >/dev/null
[ -f "$SRC" ] || { echo "ไม่พบต้นฉบับ: $SRC (บล็อก O-5)"; exit 1; }
[ -f "$REPO/content/media-manifest.json" ] || { echo "ไม่พบ content/media-manifest.json"; exit 1; }
mkdir -p "$OUTDIR"
TMP="$(mktemp -d)"; trap 'rm -rf "$TMP"' EXIT
MP4="$OUTDIR/$BASE.mp4"; POSTER="$OUTDIR/$BASE.poster.webp"

if [ ! -f "$MP4" ] || [ "${FORCE:-0}" = 1 ]; then
  VF="fps=30"   # 1920x1080 คงเดิม · 60->30fps
  X="-c:v libx264 -preset slow -profile:v high -pix_fmt yuv420p -b:v $VBITRATE"
  # shellcheck disable=SC2086
  ffmpeg -v error -y -i "$SRC" -map 0:v:0 -vf "$VF" $X -pass 1 -passlogfile "$TMP/p" -an -f mp4 /dev/null
  # shellcheck disable=SC2086
  ffmpeg -v error -y -i "$SRC" -map 0:v:0 -map 0:a:0 -vf "$VF" $X -pass 2 -passlogfile "$TMP/p" \
    -c:a aac -b:a 128k -ar 48000 -ac 2 -movflags +faststart -map_metadata -1 "$TMP/out.mp4"
  mv "$TMP/out.mp4" "$MP4"
fi

if [ ! -f "$POSTER" ] || [ "${FORCE:-0}" = 1 ]; then
  ffmpeg -v error -y -ss "$POSTER_SEC" -i "$SRC" -frames:v 1 "$TMP/poster.png"
  cwebp -quiet -q "${POSTER_Q:-80}" -m 6 "$TMP/poster.png" -o "$POSTER"
fi

python3 -I "$HERE/trailvideo_1126.py" "$SRC" "$MP4" "$POSTER" "$REPO/content/media-manifest.json" "$VBITRATE" "$POSTER_SEC"
