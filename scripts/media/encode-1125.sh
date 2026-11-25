#!/usr/bin/env bash
# media55: PDF 28 ไฟล์ของหน้า 5.5 Teaching Package (D74) -> media/out/zone5-55/<กลุ่ม>/<ชื่อ>.pdf + entry `drive-1125/sh55/*` ใน content/media-manifest.json
# ใช้: bash scripts/media/encode-1125.sh   env: FORCE=1 (คัดลอก/ลดใหม่) · media55b: Unit 1-4 EN + Teacher Guide EN ลดด้วย Quartz (ต้องมี macOS swiftc + pdftotext) · ที่เหลือคัดลอกไบต์ต่อไบต์ (ดู sh55_1125.py)
set -euo pipefail
HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO="$(cd "$HERE/../.." && pwd)"
UNESCO="${UNESCO_ROOT:-$(cd "$REPO/../.." 2>/dev/null && pwd)}"
[ -d "$UNESCO/media/src" ] || UNESCO="$(cd "$REPO/.." && pwd)"
SRC="${MEDIA_SRC_1125:-$UNESCO/media/src/2026-11-25/shared-histories}"
OUT="${MEDIA_OUT:-$UNESCO/media/out}"
command -v pdfinfo pdfdetach pdftotext swiftc python3 >/dev/null
[ -d "$SRC" ] || { echo "ไม่พบต้นฉบับ: $SRC (บล็อก O-5)"; exit 1; }
[ -f "$REPO/content/media-manifest.json" ] || { echo "ไม่พบ content/media-manifest.json — รัน encode.sh ก่อน"; exit 1; }
python3 -I "$HERE/sh55_1125.py" "$SRC" "$OUT" "$REPO/content/media-manifest.json"
