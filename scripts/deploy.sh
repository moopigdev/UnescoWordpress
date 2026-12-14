#!/usr/bin/env bash
# deploy.sh — ขึ้น Shared Heritage ไป Hostinger (staging / production) ผ่าน SSH + rsync + wp-cli บน server
#
# usage:
#   scripts/deploy.sh [staging|production] [--dry-run] [--discover] [--no-import | --refresh-only]
#     (ไม่ระบุ = staging)
#   --dry-run    พิมพ์ทุกคำสั่งที่จะรัน (ssh · rsync · wp-cli ฝั่ง server) ⛔ ไม่เชื่อมต่อ server
#                (สร้าง bundle import ในเครื่องจริงเพื่อรายงานรายการ + ขนาด แล้วลบทิ้ง)
#   --discover   อ่านอย่างเดียว: SSH ไปหา WordPress ใต้ ~/domains → พิมพ์ path + siteurl ให้ยืนยัน (ไม่เขียนอะไร)
#   --no-import  ส่งแค่โค้ด (theme + mu-plugin) + ACF/theme/permalink/purge · ไม่ import seed
#   --refresh-only  site ที่มีเนื้อหาแล้ว (production ด้วย): ไม่ส่งโค้ด · ไม่แตะ ACF/theme/permalink · ส่ง bundle import แล้วรัน
#                เฉพาะ refresh step (SH_IMPORT_ONLY=refresh — ไม่สร้าง post/term/page/option ใหม่ · ไม่ทับค่าที่ admin แก้)
#
# ลำดับ (real run):
#   0 ตรวจ local (config · key · ไฟล์) · production: ต้องมี orchestrator/deploy-approved + tree สะอาด
#   1 preflight (อ่านอย่างเดียว): siteurl ของ WP path ต้องตรง URL ที่คาด · production+import: มีเนื้อหาแล้ว = หยุด (exit 3)
#   2 production: สำรอง DB + wp-content นอก webroot + พิมพ์คำสั่ง rollback (ก่อนเขียนอะไรทั้งหมด)
#   3 prepare: mkdir mu-plugins · tmp import (นอก webroot)
#   4 rsync mu-plugin แล้ว theme (--delete เฉพาะในโฟลเดอร์ของเรา) · bundle import → tmp
#   5 post: ACF · activate theme · permalink /%postname%/ + flush · import (SH_IMPORT_SUBSIZES=1) · ลบ tmp · LiteSpeed purge
#     import มีคำเตือน (runs[-1].warnings ของรายงาน) > 0 → พิมพ์ทุกบรรทัด + exit 4 หลังทุกขั้นเสร็จ (ห้ามอ่านว่าผ่าน)
# config: scripts/deploy/hosts.env (ไม่ commit) > scripts/deploy/hosts.env.example · env ของ shell ชนะไฟล์
# รายละเอียด + rollback: docs/DEPLOY.md · ⛔ dev ไม่รันกับ server จริง — orchestrator รัน (staging ก่อนเสมอ)
set -euo pipefail

REPO="$(cd "$(dirname "$0")/.." && pwd -P)"
HERE="$REPO/scripts/deploy"
# shellcheck source=deploy/lib.sh
. "$HERE/lib.sh"

ENV=staging; DRY=0; DISCOVER=0; IMPORT=1; ENV_SET=0; NOIMP=0
for a in "$@"; do
  case "$a" in
    staging|production) [ "$ENV_SET" = 0 ] || sh_die "ระบุ environment ได้ครั้งเดียว"; ENV="$a"; ENV_SET=1 ;;
    --dry-run) DRY=1 ;;
    --discover) DISCOVER=1 ;;
    --no-import) IMPORT=0; NOIMP=$((NOIMP + 1)) ;;
    --refresh-only) IMPORT=refresh; NOIMP=$((NOIMP + 1)) ;;
    -h|--help) sed -n '2,24p' "$0"; exit 0 ;;
    *) sh_die "ไม่รู้จัก argument: $a (ดู --help)" ;;
  esac
done

[ "$NOIMP" -le 1 ] || sh_die "--no-import กับ --refresh-only ใช้ได้อย่างเดียว"
ROOT="$(sh_find_root "$REPO")"
sh_load_config "$HERE/hosts.env" "$HERE/hosts.env.example"
# ↑ lib ตั้งค่าเป็นตัวแปร shell — บอก shellcheck ว่ามีจริง
: "${SH_DEPLOY_SSH_HOST?}" "${SH_DEPLOY_SSH_PORT?}" "${SH_DEPLOY_SSH_USER?}" "${SH_DEPLOY_SSH_KEY?}" "${SH_DEPLOY_REMOTE_DIR?}"
: "${SH_STAGING_URL?}" "${SH_STAGING_WP_PATH?}" "${SH_PRODUCTION_URL?}" "${SH_PRODUCTION_WP_PATH?}" "${SH_DESIGN_ASSETS?}" "${SH_MEDIA_OUT?}"

# --- 0. production gate ก่อนอย่างอื่น (dry-run ก็ต้องมี — hook ก็บล็อก) ---
sh_require_approval "$ENV" "$ROOT"

if [ "$ENV" = production ]; then URL="$SH_PRODUCTION_URL"; WP_PATH="$SH_PRODUCTION_WP_PATH"
else URL="$SH_STAGING_URL"; WP_PATH="$SH_STAGING_WP_PATH"; fi
ENV_UP="$(printf '%s' "$ENV" | tr '[:lower:]' '[:upper:]')"
HOST="$SH_DEPLOY_SSH_HOST"; PORT="$SH_DEPLOY_SSH_PORT"; USER_="$SH_DEPLOY_SSH_USER"
KEY="$(sh_expand_home "$SH_DEPLOY_SSH_KEY")"; RDIR="$SH_DEPLOY_REMOTE_DIR"
TS="$(date +%Y%m%d-%H%M%S)"
[ -n "$HOST" ] && [ -n "$PORT" ] && [ -n "$USER_" ] && [ -n "$KEY" ] && [ -n "$URL" ] || sh_die "config ไม่ครบ (SSH host/port/user/key · URL) — ดู scripts/deploy/hosts.env.example"
case "$PORT" in *[!0-9]*) sh_die "SH_DEPLOY_SSH_PORT ต้องเป็นตัวเลข" ;; esac
case "$KEY$HOST$USER_" in *[[:space:]]*) sh_die "SSH key path / host / user ห้ามมีช่องว่าง (rsync -e แยกคำด้วยช่องว่าง)" ;; esac
case "$RDIR" in ''|/*|*..*) sh_die "SH_DEPLOY_REMOTE_DIR ต้อง relative กับ home ไม่มี .. ($RDIR)" ;; esac
if [ -n "$SH_STAGING_WP_PATH" ] && [ "${SH_STAGING_WP_PATH%/}" = "${SH_PRODUCTION_WP_PATH%/}" ]; then
  sh_die "SH_STAGING_WP_PATH = SH_PRODUCTION_WP_PATH — staging ต้องเป็นคนละ WP"
fi
if [ "$ENV" = staging ]; then sh_guard_staging_target; fi   # F1: staging ห้ามชี้ไป production (URL host · WP path) — ก่อนเชื่อมต่อ

SSH=(ssh -p "$PORT" -i "$KEY" -o IdentitiesOnly=yes -o BatchMode=yes -o StrictHostKeyChecking=accept-new -o ConnectTimeout=20)
RSH="ssh -p $PORT -i $KEY -o IdentitiesOnly=yes -o BatchMode=yes -o StrictHostKeyChecking=accept-new"
DEST="$USER_@$HOST"

# remote <phase> [args] — real: ส่ง remote.sh ทาง stdin · dry-run: พิมพ์คำสั่ง ssh แล้วรัน remote.sh --dry-run ในเครื่อง (พิมพ์อย่างเดียว)
remote() {
  local phase="$1" q=""; shift
  local a; for a in "$phase" "$@"; do q="$q $(printf '%q' "$a")"; done
  if [ "$DRY" = 1 ]; then
    sh_show "${SSH[@]}" "$DEST" "bash -s --$q" '<' scripts/deploy/remote.sh
    bash "$HERE/remote.sh" "$phase" --dry-run "$@" 2>&1
  else
    "${SSH[@]}" "$DEST" "bash -s --$q" < "$HERE/remote.sh"
  fi
}
# xrsync <args> — real: rsync · dry-run: พิมพ์
xrsync() { if [ "$DRY" = 1 ]; then sh_show rsync "$@"; else rsync "$@"; fi; }

echo "== deploy $ENV · $URL · $(git -C "$REPO" rev-parse --short HEAD 2>/dev/null || echo '?') · $TS$([ "$DRY" = 1 ] && echo ' · DRY-RUN (ไม่เชื่อมต่อ)')"

# --- discover (อ่านอย่างเดียว) ---
if [ "$DISCOVER" = 1 ]; then
  if [ "$DRY" = 0 ]; then [ -f "$KEY" ] || sh_die "ไม่พบ SSH key $KEY"; fi
  remote discover
  exit 0
fi

# --- 0. ตรวจ local ---
if [ -z "$WP_PATH" ]; then
  [ "$DRY" = 1 ] || sh_die "SH_${ENV_UP}_WP_PATH ยังไม่ตั้ง — รัน scripts/deploy.sh staging --discover แล้วใส่ใน scripts/deploy/hosts.env"
  WP_PATH="<SH_${ENV_UP}_WP_PATH>"
  sh_say "⚠ SH_${ENV_UP}_WP_PATH ยังไม่ตั้ง — แผนด้านล่างใช้ $WP_PATH แทน (real run จะหยุด)"
else
  case "$WP_PATH" in /*) ;; *) sh_die "SH_${ENV_UP}_WP_PATH ต้องเป็น absolute path ($WP_PATH)" ;; esac
  WP_PATH="${WP_PATH%/}"
fi
if [ "$DRY" = 0 ]; then
  [ -f "$KEY" ] || sh_die "ไม่พบ SSH key $KEY"
  command -v rsync >/dev/null || sh_die "ไม่พบ rsync"
fi
THEME="$REPO/wp-content/themes/sharedheritage"
MU="$REPO/wp-content/mu-plugins"
[ -d "$THEME" ] || sh_die "ไม่พบ theme $THEME"
[ -d "$MU" ] || sh_die "ไม่พบ mu-plugins $MU"
DIRTY="$(git -C "$REPO" status --porcelain -- wp-content scripts/import content 2>/dev/null || true)"
if [ -n "$DIRTY" ]; then
  [ "$ENV" = production ] && sh_die "production ต้อง deploy จาก commit — มีไฟล์ค้างใน wp-content/scripts/import/content:
$DIRTY"
  sh_say "⚠ มีไฟล์ยังไม่ commit (ส่งตามที่อยู่ในเครื่อง):"; printf '%s\n' "$DIRTY" >&2
fi

EXCL=(--exclude=.git --exclude=.playground --exclude=node_modules --exclude=.DS_Store)
RS=(-rlptzv -e "$RSH")   # ไม่ใช้ -a (-o -g ตั้ง owner ไม่ได้บน shared host) · flag ที่ openrsync ของ macOS รองรับเท่านั้น

# bundle import (ทุกไฟล์ที่ import อ่าน): scripts/import · content · ภาพ design/assets ตาม scripts/import/bundle-files.php
# (image-map "files" + ไฟล์ของ style *_ref ทุกตัวของวัตถุที่ import + seed 2026-11-17 — กฎเดียวกับ import: refs.php ·
# refs-2026-11-17.php · ภาพใหญ่ย่อเหลือ 2× ขนาดแสดงผลก่อนส่ง) · media/out เฉพาะไฟล์ใน content/media-manifest.json
LB=""
cleanup_local() { if [ -n "$LB" ]; then case "$LB" in */sh-deploy-bundle.*) rm -rf "$LB" ;; esac; fi; }
trap cleanup_local EXIT
if [ "$IMPORT" != 0 ]; then
  ASSETS="${SH_DESIGN_ASSETS:-}"; MEDIA="${SH_MEDIA_OUT:-}"
  [ -n "$ASSETS" ] || { [ -n "$ROOT" ] && ASSETS="$ROOT/design/assets"; }
  [ -n "$MEDIA" ] || { [ -n "$ROOT" ] && MEDIA="$ROOT/media/out"; }
  ASSETS="$(sh_expand_home "${ASSETS:-}")"; MEDIA="$(sh_expand_home "${MEDIA:-}")"
  [ -d "$ASSETS" ] || sh_die "ไม่พบภาพ design/assets ($ASSETS) — ตั้ง SH_DESIGN_ASSETS หรือใช้ --no-import"
  [ -d "$MEDIA" ] || sh_die "ไม่พบ media/out ($MEDIA) — ตั้ง SH_MEDIA_OUT หรือใช้ --no-import"
  PHP="$(command -v php || true)"
  [ -n "$PHP" ] || { [ -x "$HOME/Library/Application Support/Herd/bin/php" ] && PHP="$HOME/Library/Application Support/Herd/bin/php"; }
  [ -n "$PHP" ] || sh_die "ไม่พบ php ในเครื่อง (ใช้หารายการไฟล์ที่ import อ่าน) — ยังไม่ได้เชื่อมต่อ server"
  # <kind>\t<file> ต่อบรรทัด (map | ref) · ไฟล์ที่อ้างแต่ไม่มี / ชื่อไม่ปลอดภัย = php exit ≠ 0 → หยุดก่อนเชื่อมต่อ
  # <kind>\t<file>[\t<WxH>] ต่อบรรทัด: map | ref (WxH = ย่อให้ไม่เกินกล่องนี้ = 2× ขนาดแสดงผล · core-1117) | media (path ใต้ media/out
  # ตาม content/media-manifest.json) · ไฟล์ที่อ้างแต่ไม่มี / ชื่อไม่ปลอดภัย = php exit ≠ 0 → หยุดก่อนเชื่อมต่อ
  LIST="$("$PHP" "$REPO/scripts/import/bundle-files.php" "$ASSETS" "$REPO/content" "$REPO/scripts/import/image-map.json" "$MEDIA")" \
    || sh_die "ไฟล์ที่ import อ้าง (image-map / style *_ref / seed 2026-11-17 / media manifest) ไม่ครบ — ดูรายการด้านบน · ยังไม่ได้เชื่อมต่อ server"
  NA=0; NR=0; NS=0; NM=0; NB=0; FILES=""; MFILES=""; REFS=""; BAKES=""
  while IFS="$(printf '\t')" read -r kind f box; do
    [ -n "$f" ] || continue
    case "$kind" in
      map|ref)
        # sub-folder ที่ยอม = รายชื่อตายตัว (refs.php sh_import_asset_subdirs() + lineart/ ของ timeline · P-164) · ชื่อไฟล์ชั้นเดียวใต้ folder นั้น
        case "$f" in
          .*|*/.*|*..*) sh_die "ชื่อไฟล์ไม่ปลอดภัย: $f" ;;
          pages-1124/cardgame/cards/*/*) sh_die "ชื่อไฟล์ไม่ปลอดภัย: $f" ;;
          pages-1124/cardgame/cards/?*) ;;   # ไพ่ 45 ใบ (pages1124 · P-440)
          lineart/*/*|zone-banners-2026-11/*/*|zone4-animals/*/*|zone5/*/*|objects-1117/*/*|pages-1117/fills/*/*|pages-1117/guides/*/*|pages-1117/intro-icons/*/*|pages-1124/d67/*/*|pages-1124/museums/*/*|pages-1124/passport/*/*|pages-1124/cardgame/*/*|pages-1124/howbig/*/*|pages-1124/sharedhist/*/*|objects-1125/*/*|sh55/*/*) sh_die "ชื่อไฟล์ไม่ปลอดภัย: $f" ;;
          lineart/?*|zone-banners-2026-11/?*|zone4-animals/?*|zone5/?*|objects-1117/?*|pages-1117/fills/?*|pages-1117/guides/?*|pages-1117/intro-icons/?*|pages-1124/d67/?*|pages-1124/museums/?*|pages-1124/passport/?*|pages-1124/cardgame/?*|pages-1124/howbig/?*|pages-1124/sharedhist/?*|objects-1125/?*|sh55/?*) ;;   # pages-1124 = core1124 D67 + หน้า D68 (refresh-2026-11-24.php sh_import_1124_files · P-440) · objects-1125 = core1125 D70 (refresh-2026-11-25.php sh_import_1125_files) · sh55 = 5.5 pictures (refresh-2026-11-26-sh55.php sh_import_sh55_files)
          */*) sh_die "ชื่อไฟล์ไม่ปลอดภัย: $f" ;;
        esac
        [ -f "$ASSETS/$f" ] || sh_die "ไม่พบ $ASSETS/$f"
        # box = WxH (0x0 = ไม่จำกัดขนาด · กฎ PNG > 1 MB → JPEG เท่านั้น) [@RRGGBB = สีพื้นที่ภาพวางเสมอ → PNG ใหญ่แปลงเป็น JPEG บนพื้นนั้น]
        case "$box" in ''|[0-9]*x[0-9]*) ;; *) sh_die "bundle-files: ขนาดไม่ถูกต้อง ($f $box)" ;; esac
        case "${box%@*}" in *[!0-9x]*) sh_die "bundle-files: ขนาดไม่ถูกต้อง ($f $box)" ;; esac
        case "$box" in *@*) case "${box#*@}" in [0-9a-fA-F][0-9a-fA-F][0-9a-fA-F][0-9a-fA-F][0-9a-fA-F][0-9a-fA-F]) ;; *) sh_die "bundle-files: สีพื้นไม่ถูกต้อง ($f $box)" ;; esac ;; esac
        if [ "$kind" = map ]; then NA=$((NA + 1)); else NR=$((NR + 1)); REFS="$REFS $f"; fi
        [ -z "$box" ] || [ "${box%@*}" = 0x0 ] || NS=$((NS + 1))   # 0x0 = ขนาดเดิม (กฎ PNG → JPEG เท่านั้น)
        FILES="$FILES$f	$box
" ;;
      bake)
        # D62 (zone4slides-1118): ภาพ slide 16 สัตว์ — $f = zone4-slides-web/<unit>.webp · $box = "<ต้นฉบับ>TAB<spec json>" → อบเป็น WebP เล็กใน bundle
        # (ต้นฉบับ 4K ไม่ถูกส่ง) · ชื่อ/ที่มาตรวจเข้ม: ชั้นเดียวใต้ zone4-slides-web/ · ต้นฉบับ [zone4-slides/]<40 hex>.png|jpg|jpeg|webp
        bsrc="${box%%$'\t'*}"
        case "$f" in
          .*|*/.*|*..*|zone4-slides-web/*/*) sh_die "ชื่อไฟล์ไม่ปลอดภัย: $f" ;;
          zone4-slides-web/?*.webp) ;;
          *) sh_die "ชื่อไฟล์ไม่ปลอดภัย: $f" ;;
        esac
        [[ "$bsrc" =~ ^(zone4-slides/)?[0-9a-f]{40}\.(png|jpg|jpeg|webp)$ ]] || sh_die "ชื่อไฟล์ต้นฉบับไม่ปลอดภัย: $bsrc"
        [ -f "$ASSETS/$bsrc" ] || sh_die "ไม่พบ $ASSETS/$bsrc"
        NB=$((NB + 1)); BAKES="$BAKES$f"$'\t'"$box"$'\n' ;;
      media)
        # media/out: ไฟล์ชั้นบน (ชุดช้าง) · objects-1117/<trail>/<file> · intro-1117/<บท>/<file> (media-1117 · P-303)
        # · objects-1124/<trail>/<file> · zone5/<file> (media1124 · manifest drive-1124/*)
        case "$f" in
          .*|*/.*|*..*) sh_die "ชื่อไฟล์ไม่ปลอดภัย: $f" ;;
          zone5-55/*/*/*/*) sh_die "ชื่อไฟล์ไม่ปลอดภัย: $f" ;;
          zone5-55/?*/?*/?*|zone5-55/?*/?*) ;;   # PDF หน้า 5.5 (D76): zone5-55/<group>/<file> · zone5-55/translations/<lang>/<file> (ชุดที่ใช้ = manifest drive-1125/sh55/*)
          objects-1117/*/*/*|intro-1117/*/*/*|objects-1124/*/*/*|objects-1125/*/*/*|trails-1126/*/*/*|zone5/*/*) sh_die "ชื่อไฟล์ไม่ปลอดภัย: $f" ;;
          objects-1117/?*/?*|intro-1117/?*/?*|objects-1124/?*/?*|objects-1125/?*/?*|trails-1126/?*/?*|zone5/?*) ;;   # objects-1125/<trail>/<file> = D75 (sh55) · trails-1126/<trail>/<file> = D80 (วิดีโอหน้า trail)
          */*) sh_die "ชื่อไฟล์ไม่ปลอดภัย: $f" ;;
        esac
        [ -f "$MEDIA/$f" ] || sh_die "ไม่พบ $MEDIA/$f"
        NM=$((NM + 1)); MFILES="$MFILES$f
" ;;
      *) sh_die "bundle-files: ชนิดไม่รู้จัก ($kind)" ;;
    esac
  done <<< "$LIST"
  sh_say "bundle import: scripts/import + content + ภาพ $((NA + NR)) ไฟล์ (image-map $NA + style *_ref/seed $NR · ย่อเหลือ 2× $NS) + ภาพ slide อบเป็น WebP $NB ไฟล์ + media/out $NM ไฟล์"
  if [ "$DRY" = 1 ]; then for f in $REFS; do sh_say "  *_ref: $f"; done; fi
  # สร้าง bundle ในเครื่องเสมอ (dry-run ก็สร้าง เพื่อรายงานขนาดจริง แล้วลบ · ยังไม่เชื่อมต่อ server)
  LB="$(mktemp -d "${TMPDIR:-/tmp}/sh-deploy-bundle.XXXXXX")"
  mkdir -p "$LB/scripts" "$LB/assets" "$LB/media"
  cp -R "$REPO/scripts/import" "$LB/scripts/import"
  cp -R "$REPO/content" "$LB/content"
  # D83(4): กิจกรรมตัวอย่างของปฏิทิน = preview local เท่านั้น ⛔ ห้ามขึ้น staging/prod → ตัดคีย์ sample_events ออกจากสำเนาใน bundle (repo ไม่ถูกแก้)
  # · scripts/dev (events-sample.php) ไม่ถูก copy อยู่แล้ว (bundle = scripts/import เท่านั้น) · ตรวจซ้ำก่อนส่ง
  if [ -f "$LB/content/seed/events-1215.json" ]; then
    "$PHP" -r '$f = $argv[1]; $d = json_decode((string) file_get_contents($f), true); if (!is_array($d)) { fwrite(STDERR, "events-1215.json อ่านไม่ได้\n"); exit(1); } unset($d["sample_events"]); file_put_contents($f, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");' "$LB/content/seed/events-1215.json" \
      || sh_die "ตัด sample_events ออกจาก bundle ไม่สำเร็จ"
  fi
  # ตรวจ "คีย์" ไม่ใช่ข้อความ (_meta.note ของ seed เขียนถึง sample_events ได้) → ดูคีย์ในสำเนาที่ตัดแล้ว + marker meta ของ sample ใน scripts/content
  if [ -f "$LB/content/seed/events-1215.json" ] && "$PHP" -r '$d = json_decode((string) file_get_contents($argv[1]), true); exit(is_array($d) && !array_key_exists("sample_events", $d) ? 0 : 1);' "$LB/content/seed/events-1215.json"; then :; elif [ -f "$LB/content/seed/events-1215.json" ]; then sh_die "bundle ยังมีคีย์ sample_events (D83(4) ห้ามขึ้น server) — หยุด"; fi
  if grep -rEq '"sample_events"[[:space:]]*:|_sh_sample_event' "$LB/content" "$LB/scripts" 2>/dev/null || [ -e "$LB/scripts/dev" ]; then
    sh_die "bundle ยังมีกิจกรรมตัวอย่าง (D83(4) ห้ามขึ้น server) — หยุด"
  fi
  ORIG=0; NJ=0; JPEGS=""
  while IFS="$(printf '\t')" read -r f box; do
    [ -n "$f" ] || continue
    mkdir -p "$(dirname "$LB/assets/$f")"
    ORIG=$((ORIG + $(wc -c < "$ASSETS/$f")))
    if [ -n "$box" ]; then   # ภาพต้นฉบับใหญ่ → ย่อไม่เกินกล่อง · PNG > 1 MB → JPEG (GD · ไม่ขยาย · ไม่ครอป — ครอปตอน import)
      size="${box%@*}"; matte=(); case "$box" in *@*) matte=("#${box#*@}") ;; esac
      res="$("$PHP" "$REPO/scripts/import/web-image.php" "$ASSETS/$f" "$LB/assets/$f" "${size%x*}" "${size#*x}" "${matte[@]+"${matte[@]}"}")" \
        || sh_die "ย่อภาพไม่สำเร็จ (หรือ PHP ในเครื่องไม่มี GD): $f"
      case "$res" in jpeg*) NJ=$((NJ + 1)); JPEGS="$JPEGS $f" ;; esac   # ชื่อไฟล์คงเดิม (import อ่านชนิดจากเนื้อไฟล์ → .jpg)
    else
      cp "$ASSETS/$f" "$LB/assets/$f"
    fi
  done <<< "$FILES"
  # D62: ภาพ slide — อบจากต้นฉบับ (4K) เป็น WebP เล็กต่อหน่วย (กล่อง Figma × ความละเอียด · fit/trim ตาม seed) · PHP + GD (ไม่มี WebP = หยุด)
  BAKED_FROM=0
  while IFS="$(printf '\t')" read -r f bsrc bspec; do
    [ -n "$f" ] || continue
    mkdir -p "$(dirname "$LB/assets/$f")"
    BAKED_FROM=$((BAKED_FROM + $(wc -c < "$ASSETS/$bsrc")))
    "$PHP" "$REPO/scripts/import/slide-image.php" "$ASSETS/$bsrc" "$LB/assets/$f" "$bspec" > /dev/null \
      || sh_die "อบภาพ slide ไม่สำเร็จ (หรือ PHP ในเครื่องไม่มี GD WebP): $bsrc"
  done <<< "$BAKES"
  while IFS= read -r f; do
    [ -n "$f" ] || continue
    mkdir -p "$(dirname "$LB/media/$f")" && cp "$MEDIA/$f" "$LB/media/$f"
  done <<< "$MFILES"
  kb() { du -sk "$1" | cut -f1; }
  sh_say "PNG > 1 MB → JPEG: $NJ ไฟล์"
  for f in $JPEGS; do sh_say "  jpeg: $f ($(( $(wc -c < "$ASSETS/$f") / 1024 )) KB → $(( $(wc -c < "$LB/assets/$f") / 1024 )) KB)"; done
  [ "$NB" = 0 ] || sh_say "ภาพ slide: $NB ไฟล์ WebP $(( $(kb "$LB/assets/zone4-slides-web") / 1024 )) MB (ต้นฉบับที่อ่านรวม $(( BAKED_FROM / 1048576 )) MB ไม่ถูกส่ง)"
  sh_say "ขนาด bundle: assets $(( $(kb "$LB/assets") / 1024 )) MB (ต้นฉบับ $(( ORIG / 1048576 )) MB) · media $(( $(kb "$LB/media") / 1024 )) MB · scripts+content $(( ( $(kb "$LB/scripts") + $(kb "$LB/content") ) / 1024 )) MB · รวม $(( $(kb "$LB") / 1024 )) MB"
  if [ "$DRY" = 1 ]; then
    rm -rf "$LB"; LB=""
    LB_SHOW="<local-bundle>"
    sh_say "  <local-bundle> = mktemp ในเครื่อง: scripts/import/ · content/ · assets/ ($((NA + NR)) ไฟล์จาก $ASSETS · $NS ไฟล์ย่อ 2×) · media/ ($NM ไฟล์จาก $MEDIA ตาม manifest)"
  fi
fi

RARGS=(--env="$ENV" --path="$WP_PATH" --url="$URL" --prod-url="$SH_PRODUCTION_URL" --dir="$RDIR" --ts="$TS" --import="$IMPORT")

echo "-- 1. preflight (อ่านอย่างเดียว)"
set +e; remote preflight "${RARGS[@]}"; rc=$?; set -e
if [ "$rc" = 3 ]; then sh_say "⛔ หยุด: production มีเนื้อหาแล้ว — ถามเจ้าของก่อน (ส่งแค่โค้ด: --no-import · แก้ค่าที่ import รุ่นเก่าเขียนผิด: --refresh-only)"; exit 3; fi
[ "$rc" = 0 ] || sh_die "preflight ไม่ผ่าน (exit $rc) — ยังไม่ได้แตะ server"

if [ "$ENV" = production ]; then
  echo "-- 2. backup production (DB + wp-content → ~/$RDIR/backups/$ENV-$TS)"
  remote backup "${RARGS[@]}"
fi

echo "-- 3. prepare"
remote prepare "${RARGS[@]}"

if [ "$IMPORT" = refresh ]; then
  echo "-- 4. rsync (refresh-only: ไม่ส่งโค้ด · bundle import → tmp)"
else
  echo "-- 4. rsync (mu-plugin → theme)"
  for e in "$MU"/*; do
    [ -e "$e" ] || continue
    b="$(basename "$e")"
    if [ -d "$e" ]; then   # --delete เฉพาะในโฟลเดอร์ของเราเอง
      xrsync "${RS[@]}" --delete "${EXCL[@]}" "$e/" "$DEST:$WP_PATH/wp-content/mu-plugins/$b/"
    else                   # ไฟล์ loader — ไม่มี --delete (ห้ามแตะ mu-plugin อื่นของ Hostinger)
      xrsync "${RS[@]}" "$e" "$DEST:$WP_PATH/wp-content/mu-plugins/$b"
    fi
  done
  xrsync "${RS[@]}" --delete "${EXCL[@]}" "$THEME/" "$DEST:$WP_PATH/wp-content/themes/sharedheritage/"
fi
if [ "$IMPORT" != 0 ]; then
  xrsync "${RS[@]}" "${EXCL[@]}" "${LB:-${LB_SHOW:-}}/" "$DEST:$RDIR/tmp-$ENV-$TS/"
fi

if [ "$IMPORT" = refresh ]; then echo "-- 5. post (refresh-only: import SH_IMPORT_ONLY=refresh · ลบ tmp · purge)"
else echo "-- 5. post (ACF · theme · permalink · import · ลบ tmp · purge)"; fi
set +e; remote post "${RARGS[@]}"; rc=$?; set -e
if [ "$rc" = 4 ]; then
  sh_say "⛔ deploy ส่งครบแล้ว แต่ import มีคำเตือน (จำนวน + รายการอยู่ด้านบน · รายงาน ~/$RDIR/logs/import-$ENV-$TS.json → runs[-1].warnings)"
  sh_say "   ห้ามรายงานว่าผ่าน — ตรวจทุกบรรทัด (ไฟล์ที่ไม่ได้ส่ง = ช่องในหน้าเว็บยังเป็นข้อความ) · exit 4"
  [ "$ENV" = production ] && sh_say "   rollback: ~/$RDIR/backups/$ENV-$TS/ROLLBACK.txt · ⛔ orchestrator: ลบ orchestrator/deploy-approved ทันที"
  exit 4
fi
[ "$rc" = 0 ] || sh_die "post ล้ม (exit $rc)$([ "$ENV" = production ] && echo " — rollback: ~/$RDIR/backups/$ENV-$TS/ROLLBACK.txt")"

echo "== เสร็จ: $ENV $URL"
if [ "$ENV" = production ]; then
  echo "   rollback: ~/$RDIR/backups/$ENV-$TS/ROLLBACK.txt บน server (docs/DEPLOY.md §Rollback)"
  echo "   ⛔ orchestrator: ลบ orchestrator/deploy-approved ทันที (อนุมัติใช้ครั้งเดียว)"
fi
