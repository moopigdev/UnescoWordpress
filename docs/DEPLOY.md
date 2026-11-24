# DEPLOY — Hostinger `sharedheritage.net`

## ข้อเท็จจริง (ตรวจ 2026-10-27)
Business plan · **live สาธารณะ** · WP เปล่า (0 page · theme `hostinger-ai-theme`) · Wordfence · LiteSpeed · PHP 8.5 บน server · DNS Squarespace → 156.67.222.233 · owner it.bgk@unesco.org แชร์สิทธิ์มา
- **PHP CLI `disable_functions`** (orchestrator อ่านผ่าน SSH 2026-10-27): `system, exec, shell_exec, passthru, mysql_list_dbs, ini_alter, dl, symlink, link, chgrp, leak, popen, apache_child_terminate, virtual, mb_send_mail, proc_open` → **wp-cli ที่ spawn process พังทุกคำสั่ง**: `wp db export|import|query|cli` (เรียก mysqldump/mysql) · `wp rewrite structure` (เรียก `wp rewrite flush` ผ่าน launch) · `wp rewrite flush --hard` · `--launch` (deploy staging ครั้งแรกหยุดที่ตรงนี้: `Cannot do 'launch option': … proc_open() … disabled`) · ใช้ได้: option / plugin / theme / post list / config get / eval / eval-file / cache / litespeed-purge
- `/usr/bin/mysqldump` และ `/usr/bin/mysql` มีบน server (ตรวจแล้ว) — script เรียกตรงจาก shell แทน `wp db …`

## การเข้าถึง (2026-10-27)
- hPanel: บัญชี it.bgk@unesco.org (เราเป็นผู้ร่วมงาน) · staging = `staging.sharedheritage.net` (สร้าง 2026-10-27 · คัดลอกจาก prod · WP + DB แยก)
- SSH: port 65002 · user u972755030 · host 156.67.222.233 · คีย์ `~/.ssh/sharedheritage_hostinger` (ed25519 เฉพาะงานนี้ · ไม่มี passphrase · อยู่นอก repo) · เจ้าของต้องเปิด SSH + เพิ่ม public key ใน hPanel ก่อน
- ครั้งแรกที่ต่อ SSH: script ใช้ `StrictHostKeyChecking=accept-new` (จำ host key ครั้งแรก) → เทียบ fingerprint ก่อนรันจริง: `ssh-keygen -l -F '[156.67.222.233]:65002'` ต้องได้ `ED25519 SHA256:NOwtpIZ2NzL3jgjGNSu9vzFc/RXp1gbQycagapZHaEs` (ไม่ตรง = หยุด · ลบด้วย `ssh-keygen -R '[156.67.222.233]:65002'` แล้วถามเจ้าของ)

## กติกา (hook บังคับ)
1. **staging ก่อนเสมอ** (`scripts/deploy.sh staging`) — ต้องมี staging ใน hPanel + SSH/key ก่อน (O-6, เจ้าของทำ/อนุญาต)
2. **production ต้องมี `orchestrator/deploy-approved`** — orchestrator เขียนหลังเจ้าของตอบ "ใช่" ในแชทเท่านั้น (ไม่มีไฟล์ = guard-bash บล็อก `deploy.sh` ที่ไม่ใช่ staging และ rsync/scp/sftp ไปโฮสต์ปลายทาง · `deploy.sh` ตรวจซ้ำเอง: ไม่มีไฟล์/ไฟล์ว่าง = exit 1 แม้ `--dry-run`) · ลบไฟล์ทันทีหลัง deploy เสร็จ — การอนุมัติใช้ครั้งเดียว
3. dev ⛔ ไม่ deploy เอง · `deploy.sh` เขียนโดย wp-dev แต่รันโดย orchestrator

## `scripts/deploy.sh`
```
scripts/deploy.sh [staging|production] [--dry-run] [--discover] [--no-import | --refresh-only]     # ไม่ระบุ = staging
```
| flag | ทำอะไร |
|---|---|
| `--dry-run` | พิมพ์ทุกคำสั่ง (ssh · rsync · wp-cli ฝั่ง server แบบ copy-paste ได้) **ไม่เชื่อมต่อ server** · check ฝั่ง server ถือว่าผล "ยังไม่มี" เพื่อให้เห็นคำสั่งที่จะตามมา |
| `--discover` | อ่านอย่างเดียว: SSH ไปหา `wp-config.php` ใต้ `~/domains` (ลึก 4) → พิมพ์ path · siteurl · home · theme ที่ active ไม่เขียนอะไร |
| `--no-import` | ส่งแค่โค้ด + ACF/theme/permalink/purge · ไม่ import seed (deploy ซ้ำเพื่อแก้โค้ด · หรือ prod ที่มีเนื้อหาแล้ว) |
| `--refresh-only` | site ที่มีเนื้อหาแล้ว (**ใช้กับ production ได้** · preflight ไม่หยุด exit 3): **ไม่ส่งโค้ด** · ไม่แตะ ACF/theme/permalink · ส่ง bundle import แล้วรัน `import.php` ด้วย `SH_IMPORT_ONLY=refresh` = เฉพาะ refresh step ที่ site ยังไม่เคยรันจนเสร็จ (`scripts/import/refresh.php`) · **ไม่สร้าง** post/term/page/option/menu (หาของเดิมด้วย `_sh_import_key`) · แก้เฉพาะค่าที่ยังเป็นของ import (ค่าที่ admin แก้ไม่ถูกทับ) · production ยังสำรองก่อน (ขั้น 2) · ใช้คู่กับ `--no-import` ไม่ได้ |

**config** `scripts/deploy/hosts.env` (คัดลอกจาก `hosts.env.example` · gitignored · ไม่มีความลับ) · ลำดับ: env ของ shell > `hosts.env` > `hosts.env.example` · อ่านแบบ KEY=VALUE (ไม่ source) เฉพาะ key ที่รู้จัก
- `SH_DEPLOY_SSH_{HOST,PORT,USER,KEY}` · `SH_DEPLOY_REMOTE_DIR` (default `sh-deploy` — relative กับ home บน server = นอก webroot: `tmp-*` · `backups/` · `logs/`)
- `SH_STAGING_URL` / `SH_STAGING_WP_PATH` · `SH_PRODUCTION_URL` / `SH_PRODUCTION_WP_PATH` (WP path = absolute · ค่าจริงอยู่ใน example แล้ว · ยืนยันด้วย `--discover`) · **production ต้องตั้งเสมอแม้ deploy staging** — `staging` หยุดก่อนเชื่อมต่อถ้า host ของ staging URL = host production (ไม่สน scheme · `www.` · ตัวพิมพ์ · slash ท้าย) · prod URL/path ว่าง · staging path = prod path หรือครอบ prod path (staging เป็นโฟลเดอร์ลูกของ prod `public_html/staging` = ปกติของ Hostinger) · และ preflight บน server หยุดถ้า siteurl จริงของ staging เป็น host production · `SH_DESIGN_ASSETS` / `SH_MEDIA_OUT` (ว่าง = `Unesco/design/assets` · `Unesco/media/out`)

**ลำดับที่ script ทำ** (ไฟล์ฝั่ง server = `scripts/deploy/remote.sh` ส่งทาง `ssh … bash -s -- <phase>` · ไม่ต้องติดตั้งอะไรบน server นอกจาก wp-cli ของ Hostinger)
0. local: config ครบ · key มีจริง · production: `deploy-approved` + **tree ต้องสะอาด** (wp-content · scripts/import · content) · import: **ทุกไฟล์ที่ import อ่าน** ต้องมีใน design/assets — รายการจาก `php scripts/import/bundle-files.php <assets>` (โค้ดเดียวกับ import: `scripts/import/refs.php`) = image-map "files" + ไฟล์ของ style `*_ref` ทุกตัวของวัตถุที่ import (ภาพครอป `<ref>.crop-<node>.png` ของ design-dev) + `line_art_ref` ของ timeline เป็น `lineart/<file>` · ชื่อไฟล์ต้องอยู่ที่ราก assets ยกเว้น `lineart/<file>` ชั้นเดียว (P-164 · `lineart/x/y` · `lineart/.x` · `lineart/../x` · `<โฟลเดอร์อื่น>/x` = ไม่ปลอดภัย) · ขาด/ชื่อไม่ปลอดภัย = หยุดก่อนเชื่อมต่อ (ต้องมี php ในเครื่อง · Herd ก็ได้) · `--dry-run` พิมพ์จำนวน + ชื่อไฟล์ `*_ref` ทุกตัว
1. **preflight** (อ่านอย่างเดียว): `wp core is-installed` · `siteurl` ของ WP path **ต้องตรง URL ที่คาด** (ไม่ตรง = หยุด · กันส่งผิด site) · พิมพ์ theme + จำนวน object/timeline_item · **production + import + มี object/timeline_item อยู่แล้ว → หยุด exit 3** (ห้าม import ทับ prod · ถามเจ้าของ · ส่งแค่โค้ดใช้ `--no-import`)
2. **production เท่านั้น — สำรองก่อนเขียนอะไรทั้งหมด:** `mysqldump` ตรง (ไม่ใช่ `wp db export`) + `tar wp-content` + theme เดิม → `~/sh-deploy/backups/production-<ts>/` (chmod 700/600) + `ROLLBACK.txt` (พิมพ์ออกจอด้วย)
   - ค่า DB จาก `wp config get DB_NAME|DB_HOST|DB_CHARSET|DB_USER|DB_PASSWORD` (อ่าน wp-config · ไม่ spawn) · `DB_HOST` แยก host/port/socket → `db-conn.cnf` (ไม่มีรหัส) · user/รหัส → option file ชั่วคราว `mktemp ~/sh-deploy/.db-cnf.*` (600 ในโฟลเดอร์ 700 · ค่าไม่ขึ้นจอ/argv/log) → `mysqldump --defaults-extra-file=<ไฟล์> --single-transaction --quick --skip-lock-tables --no-tablespaces --default-character-set=<DB_CHARSET|utf8mb4> --result-file=db.sql <DB_NAME>` → ลบไฟล์ทันที (trap แม้ dump พัง)
   - ไม่มี `mysqldump` · dump ล้ม · บรรทัดสุดท้ายของ `db.sql` ไม่มี `Dump completed` = **หยุดก่อนส่งไฟล์ใดๆ**
3. prepare: `mkdir -p wp-content/mu-plugins` · โฟลเดอร์ tmp import
4. rsync (`-rlptz` · exclude `.git` `.playground` `node_modules` `.DS_Store`): mu-plugin ทีละรายการ (โฟลเดอร์ `sharedheritage-core/` ใช้ `--delete` ภายในโฟลเดอร์ตัวเอง · ไฟล์ loader `sharedheritage-core.php` ไม่มี `--delete`) → theme `sharedheritage/` (`--delete` ภายในโฟลเดอร์ theme) · **ไม่แตะ wp-content อื่น** (mu-plugin ของ Hostinger · theme อื่น · uploads) · import: bundle (`scripts/import/` · `content/` · ภาพ 191 ไฟล์ = image-map 169 + style `*_ref` 22 (นับ 2026-10-28) · `media/out` ยกเว้น `*.html`) → `~/sh-deploy/tmp-<env>-<ts>/` · ⚠ ก่อน 2026-10-28 bundle มีแค่ image-map → ภาพครอป 22 ไฟล์ไม่ถูกส่ง → prod import (2026-10-27 23:40) เก็บชื่อไฟล์เป็นข้อความ → หน้า detail ไม่เข้าโหมด placed (แก้: §แก้ prod หลัง go-live) · `--refresh-only`: ไม่มี rsync โค้ด มีแต่ bundle
5. post: ACF ฟรี (ข้ามถ้ามี ACF Pro active · ติดตั้ง/activate ถ้ายังไม่มี) · `wp theme activate sharedheritage` (ถ้ายังไม่ active) · permalink ด้วย `wp eval` 2 process (ไม่ใช้ `rewrite structure` / `flush --hard` — proc_open): (1) `$wp_rewrite->set_permalink_structure('/%postname%/')` ถ้ายังไม่ใช่ (2) process ใหม่ `flush_rewrite_rules(false)` (rules ว่าง = หยุด) แล้ว `.htaccess`: มี `# BEGIN WordPress` แล้ว = **ไม่แตะ** (staging มีอยู่แล้ว) · ไม่มี = เขียนบล็อกด้วย `save_mod_rewrite_rules()` (บังคับ filter `got_rewrite` = true เพราะ CLI ไม่รู้ว่า server เป็น LiteSpeed) · เขียนไม่ได้ = หยุด · import: `SH_IMPORT_ASSETS_DIR=<tmp>/assets SH_IMPORT_MEDIA_DIR=<tmp>/media SH_IMPORT_SUBSIZES=1 SH_IMPORT_REPORT=~/sh-deploy/logs/import-<env>-<ts>.json wp eval-file <tmp>/scripts/import/import.php` (mode `missing` = ไม่ทับของที่ admin แก้ · `--refresh-only` เพิ่ม `SH_IMPORT_ONLY=refresh` และข้าม ACF/theme/permalink) · **คำเตือน import = `runs[-1].warnings` ของรายงาน** (ไม่ใช่ key ระดับบนสุด) — script อ่านด้วย `wp eval` แล้วพิมพ์ทุกบรรทัด + `SH_IMPORT_WARNINGS=<n>` · **> 0 = `⛔` แล้ว `deploy.sh` exit 4** หลังทุกขั้นเสร็จ (ไฟล์ส่งแล้ว · tmp ลบแล้ว · purge แล้ว — exit 4 = "ห้ามรายงานว่าผ่าน" ไม่ใช่ rollback อัตโนมัติ) · อ่านรายงานไม่ได้ / ไม่มี `runs[-1].warnings` = หยุด (ไม่ถือว่า 0) · **ลบ tmp เสมอ** (trap แม้ import พัง) · **cache (ล้ม = warning ไม่ fatal · deploy ถือว่าสำเร็จ)**: `wp litespeed-purge all` ยิง HTTP ไปที่เว็บ → staging ไม่มี DNS ได้ `Could not notify the web server to purge.` (เจอจริง 2026-10-27 รอบ 2) · ลำดับ: (1) `wp cache flush` (2) `wp litespeed-purge all` ถ้ามีคำสั่ง · ถ้าอะไรล้ม พิมพ์ ⚠ ให้ **purge เองใน wp-admin › LiteSpeed Cache › Toolbox › Purge All หรือ hPanel** · ⛔ script ไม่ลบไฟล์ใต้ `wp-content/litespeed/` เอง (page cache ที่ยังค้างอ้าง CSS/JS ที่ minify ไว้ → 404)
- idempotent: รันซ้ำได้ — rsync ส่งเฉพาะที่ต่าง · ACF/theme ข้ามถ้ามีแล้ว · permalink ข้ามถ้าตั้งแล้ว · import หาเดิมด้วย `_sh_import_key` (รอบ 2 สร้างใหม่ 0)
- **resume หลัง staging ครั้งแรกหยุด (2026-10-27 · หยุดที่ permalink ก่อน import):** รัน `scripts/deploy.sh staging` ซ้ำได้เลย — ACF (ติดตั้ง+active แล้ว) / theme (active แล้ว) / permalink (option ถูกตั้งก่อน wp-cli พัง) ถูกข้าม → flush → import (bundle ส่งใหม่ไป tmp ใหม่ · tmp เดิมถูกลบแล้ว) · จำลอง offline 2 รอบติดกันถึง import ทั้งคู่

## แก้ prod หลัง go-live: ภาพครอปหน้า detail (deploy-crops · 2026-10-28)
อาการ: หน้า detail ที่มีภาพครอปไม่เข้าโหมด placed (`sh-detail__media--placed`) · รายงาน `~/sh-deploy/logs/import-production-20261027-234048.json` → `runs[-1].warnings` = 22 บรรทัด `style *_ref without file (kept as text): <sha>.crop-<x>-<y>.png (…)`
แก้ = refresh step `2026-10-28-layout-refs` (`scripts/import/refresh.php`): ทุกวัตถุที่ import · ทุก `*_ref` ใน `sh_layout` ที่ **ยังเป็นข้อความเท่ากับค่า seed ที่ตำแหน่ง (key path) เดียวกันเป๊ะ** → attachment id (คัดลอกไฟล์ครอปเข้า media library ครั้งเดียวต่อไฟล์) · ค่าอื่น (admin พิมพ์ชื่ออื่น · เลือก attachment เอง · ลบ/ย้าย key · JSON เสีย) **ไม่แตะ** · key อื่นใน `sh_layout` คงตามที่เก็บ · บันทึกว่าเสร็จ (`sh_import_refresh_done`) เมื่อไม่เหลือค่าที่หาไฟล์ไม่เจอ (ขาดไฟล์ = ลองใหม่รอบหน้า) · รันซ้ำ = แก้ 0
ลำดับ (orchestrator · หลัง review ผ่าน + merge + เจ้าของตอบ "ใช่" + เขียน `orchestrator/deploy-approved`):
1. `scripts/deploy.sh production --refresh-only --dry-run` — อ่านแผน: bundle 191 ไฟล์ (`*_ref` 22 ชื่อ) · ขั้น 2 backup · ไม่มี rsync โค้ด · ไม่มี ACF/theme/permalink · import มี `SH_IMPORT_ONLY=refresh`
2. `scripts/deploy.sh production --refresh-only` — preflight → backup (จด `ROLLBACK.txt`) → bundle → import refresh-only → อ่านคำเตือน → purge
3. คาด: `SH_IMPORT_WARNINGS=0` · exit 0 · รายงาน `runs[-1]`: `"only":"refresh"` · `"refresh":["2026-10-28-layout-refs"]` · `created.attachment` ≤ 22 · `updated.layout_ref` ≤ 22 (น้อยกว่าเมื่อ admin แก้ค่าไปแล้ว) · `warnings` [] · หน้า detail placed = 12 ชิ้น (เท่า local fresh import) · smoke `SMOKE_BASE=https://sharedheritage.net bash scripts/smoke.sh`
4. ลบ `orchestrator/deploy-approved` · (ถ้ารันซ้ำ: `refresh` [] · updated {} · ไม่มีอะไรเปลี่ยน)
- exit 4 = ยังมีคำเตือน → อ่านรายการที่พิมพ์ · step ยังไม่ถูกบันทึกว่าเสร็จ → แก้ไฟล์แล้วรัน `--refresh-only` ซ้ำได้
- ⛔ ห้ามใช้ import เต็มบน prod (preflight หยุด exit 3 อยู่แล้ว) · ห้าม `SH_IMPORT_MODE=overwrite` บน prod (ทับงานของทีม UNESCO)
- rollback: ทั้งก้อน = `ROLLBACK.txt` ของชุดสำรองขั้น 2 (§Rollback) ⚠ คืน DB = สิ่งที่ทีม UNESCO แก้หลังเวลาสำรองหายด้วย → คืนเฉพาะเมื่อหน้าเว็บพัง · ค่าเดิมของแต่ละ `*_ref` = ชื่อไฟล์ใน seed `content/seed/objects.json` (`figma[Final].style`) ใส่กลับทางกล่อง `sh_layout` ใน wp-admin ได้ · attachment ครอปที่สร้างแล้วไม่กระทบหน้าอื่น

## รอบ Figma 2026-11-11 (core-hzd · D37 D38 D40 · BACKLOG #5 #7 #8 #13 #16 #19) — prod ที่มีเนื้อหาแล้ว
**ไฟล์ใน bundle เพิ่ม:** ภาพจาก seed ใหม่ (`refs.php sh_import_seed_asset_values()`): banner zone 1–3 `zone-banners-2026-11/<file>` · หน้าคั่น Zone 4 `zone4-animals/<file>` (สัตว์ 17 + พื้นเส้นประ + แถบ ZONE) · Zone 5 `zone5/<file>` 16 ไฟล์ (`zones.json` zone 5 `page` · P-172) · **sub-folder ที่ยอม = ชั้นเดียว รายชื่อตายตัว** `lineart/` `zone-banners-2026-11/` `zone4-animals/` `zone5/` (deploy.sh `case` + `refs.php sh_import_asset_subdirs()`) · `<sub>/<sub>/x` · `<sub>/.x` · `<sub>/../x` · โฟลเดอร์อื่น = หยุดก่อนเชื่อมต่อ · `--dry-run` พิมพ์ทุกชื่อในบรรทัด `*_ref:`
**refresh step (`scripts/import/refresh-2026-11.php` · รันใน `--refresh-only` · ครั้งเดียวต่อ site):**
- `2026-11-11-zones` ชื่อ zone 1–3 (term name) · `sh_card_title` · `sh_cover_image` (banner ใหม่) → แทน **เฉพาะเมื่อค่าบน site ยังเท่าค่าที่ import รุ่นก่อนเขียน** (`scripts/import/legacy-values.json` = ค่าจากประวัติ git ของ seed · สร้างด้วย `build-legacy-values.py` · ภาพ = attachment ที่ key เป็น cover เดิม) · `sh_intro` `sh_intro_full` เติมเมื่อว่าง
- `2026-11-11-objects` วัตถุ 15: `post_title` `sh_title_raw` `sh_caption` + แถวข้อมูล (`sh_period` … `sh_object_biography`) → แทนเฉพาะค่าที่ยังเท่าค่า import เดิม · **slug ไม่เปลี่ยน** (`/object/<slug>/` เดิมใช้ได้) · Pod Duang `sh_title_raw` ที่ทีมแก้บน prod 2026-10-28 (ขึ้นบรรทัด → ช่องว่าง) นับเป็นค่า import (`EXTRA` ใน build script)
- `2026-11-11-chooser` zone 4: `sh_link_page` = หน้า Timeline (ค่า import เดิม) → ว่าง (การ์ดหน้าแรกไป `/zone/zone-4/`) · `sh_cover_image` `sh_banner_image` + trail `sh_chooser_image` เติมเมื่อว่าง · ⚠ ต้อง deploy theme ที่มีหน้าคั่น (`taxonomy-zone-zone-4.php` หรือเทียบเท่า) **พร้อมกัน** — ไม่งั้น `/zone/zone-4/` แสดงหน้า zone แบบกริด
- `2026-11-11-zone5` zone 5: `sh_has_page` → true + ภาพ/ข้อความ/ป้าย "Coming soon" ของหน้าเติมเมื่อว่าง · ชื่อ/card title zone 5 ("Minds’s" → "Minds’") เมื่อยังเป็นค่า import เดิม · seed มาแล้ว (P-172 ปิด) — seed ไม่มีหน้า = step ไม่ถูกบันทึกว่าเสร็จ (ไม่เตือน)
- `2026-11-11-media-replace` ไฟล์ใน `media/out` ที่เปลี่ยนแต่ชื่อเดิม (`walking.webm` v2 · BACKLOG #5): attachment ที่ import สร้าง (key `media:walking.webm`) ถ้า sha256 ของไฟล์บน site = ไฟล์รุ่นเก่า (`legacy-values.json` `media`) → **เขียนทับไฟล์เดิม** (id/URL เดิม) + อัปเดต `_wp_attachment_metadata` (filesize · length · width/height) · admin เปลี่ยนไฟล์แล้ว = ไม่ทับ · poster ไม่เปลี่ยน · ⚠ URL เดิม → หลัง deploy ต้อง purge LiteSpeed (ขั้น 5 ทำอยู่แล้ว) · browser ที่ cache ไฟล์เก่าอาจเห็นของเก่าจนหมดอายุ (DEFERRED)
ลำดับ (orchestrator · หลังหน้า theme ของรอบนี้ merge แล้ว): `deploy.sh staging` (หรือ `production --no-import` ส่งโค้ด) → `deploy.sh production --refresh-only --dry-run` → `--refresh-only` · คาด `runs[-1].refresh` = 5 step (zone5 ซ้ำได้จนมี seed) · `warnings` [] · รันซ้ำ = แก้ 0

## รอบ 2026-11-18 (elephanttext-1118 · D61) — refresh step `2026-11-18-elephant-text` (`scripts/import/refresh-2026-11-18.php`)
- วัตถุช้าง 15: `post_title` · `sh_title_raw` · `sh_caption` → ข้อความ Figma ใหม่ **เฉพาะเมื่อค่าบน site ยังเป็นของ importer** (`title_prev` · `title_raw_prev` · `caption_prev` ใน seed + ค่าใน `legacy-values.json`) · `sh_title_raw` เทียบหลังยุบช่องว่าง/ขึ้นบรรทัดเป็นช่องว่างเดียว (Pod Duang ที่ทีมแก้ 2026-10-28 ยังนับเป็นของ importer · P-401) · caption ว่างของ Bas-relief = เติม (P-403) · ค่าที่เท่าของใหม่อยู่แล้ว = ไม่แตะ · admin แก้ = ไม่ทับ (`kept_admin`) · `sh_title_raw` ไม่ถูกเขียนถ้า title ถูก admin แก้ · slug/URL ไม่เปลี่ยน · ไม่สร้าง/ไม่ลบ
- การ์ด timeline `post_title` (items[].title_prev: card 7 "Elephant and mahout kendi" · card 8 "Patola cloth") ตามกติกาเดียวกัน
- ⚠ prod ณ cf3b01a **หน้า detail แสดงข้อความ Figma ใหม่อยู่แล้ว** (importer รอบ D40 อ่าน `figma_2026_11` · ตรวจ 2026-11-18 ด้วย GET หน้าสาธารณะ 15 ชิ้น) → คาด `runs[-1].updated` = `timeline_card_title: 2` เท่านั้น · `refresh` = `["2026-11-18-elephant-text"]` · warnings [] · รันซ้ำ = แก้ 0
- ลำดับ: `deploy.sh production --refresh-only --dry-run` → `--refresh-only` (ไม่ต้องส่งไฟล์ภาพเพิ่ม · ไม่มี theme เปลี่ยน)

## รอบ 2026-11-18 (homehero-1118 · BACKLOG #43) — refresh step `2026-11-18-home-hero` (`scripts/import/refresh-2026-11-18.php`)
- ภาพ hero หน้า Home → Figma `88d09cb8…` (ข้อความในภาพ "Creations that Bind **Southeast** Asia" · เดิม `2e3fa9c4…` "South-East Asia") · `image-map.json` `pages.home.hero` เปลี่ยน (fresh import ใช้ภาพใหม่เลย) · `pages.intro.cover` ยังเป็น `2e3fa9c4` (ไม่แตะ)
- step: `sh_home_hero_image` ของหน้า Home → attachment ใหม่ (key `asset:88d09cb8…` · ไฟล์ `home-hero-1…jpg`) **เฉพาะเมื่อค่าบน site ยังเป็น attachment ที่ importer สร้างจาก `2e3fa9c4`** (key `asset:2e3fa9c4…`) · admin เลือกภาพอื่น/ล้างช่อง = ไม่ทับ (`kept_admin`) · attachment เดิมไม่ถูกลบ (ปก Introduction ยังใช้) · ไม่มีหน้า Home = ไม่ทำอะไร · ไฟล์ใหม่ไม่อยู่ใน bundle = warning + step ไม่ถูกบันทึกว่าเสร็จ (รันใหม่ได้)
- ต้องส่งไฟล์ภาพ: bundle ของ `deploy.sh` อ่าน `image-map.json` `files` → `88d09cb8…jpg` เข้า bundle เอง (ไม่มี theme เปลี่ยน)
- **คาด `runs[-1]` บน prod (5145a5b → รอบนี้):** `refresh` = `["2026-11-18-home-hero"]` · `updated` = `{"home_hero_swapped": 1}` · `kept_admin` [] · `warnings` [] · รันซ้ำ = `refresh` [] · แก้ 0 (ตรวจใน local จำลอง: import 5145a5b → refresh → hero id เปลี่ยน · รันบังคับซ้ำแก้ 0 · admin เลือกภาพเอง = `kept_admin` 1 · ล้างช่อง = `kept_admin` 1)
- หลัง deploy: purge LiteSpeed (ขั้น 5 ทำอยู่แล้ว) · เปิด `/` เห็น "Creations that Bind Southeast Asia" (incognito)
- ลำดับ: `deploy.sh production --refresh-only --dry-run` → `--refresh-only`

## รอบ 2026-11-18 (zone4slides-1118 · BACKLOG #44 · D62) — slide ของ 16 สัตว์ · refresh step `2026-11-18-zone4-slides` (`scripts/import/slides.php`)
- **ต้องส่งโค้ดด้วย** (theme `page-timeline.php` · `timeline.js/css` · `zone4/animals.php` + mu-plugin ฟิลด์ใหม่ `sh_step_1..3` / `sh_slide_reflection_*` + `inc/slides.php` route) → ลำดับ: `--no-import` (โค้ด) แล้ว `--refresh-only` (ข้อมูล) · สลับลำดับก็ปลอดภัย (ยังไม่มี slide = ไอคอนแถบ timeline ลิงก์หน้า trail เหมือนเดิม · หน้าคั่น Zone 4 ช้างลิงก์ `/timeline/` ตามเดิม · สัตว์อื่นไม่ลิงก์) · **ไม่ต้อง flush permalink** (route อ่านจาก path ใน filter `request` ไม่ใช่ rewrite rule)
- step: สร้าง `timeline_item` 125 ชิ้น (key `timeline:<trail>:<n>` · ช้าง `timeline:elephant:<n>` ไม่แตะ) + ภาพ + Reflection 16 trail (term meta · **เฉพาะเมื่อว่าง** · ต่างจาก seed = `kept_admin`) · slide ที่มีอยู่แล้ว = เติมเฉพาะช่องว่าง (ช่อง "ภาพใต้เส้น" เป็นกลุ่ม: มีตัวใดตัวหนึ่งแล้ว = ไม่เติมที่เหลือ) · ไม่ลบอะไร · `object_slug` ไม่พบบน site = คำเตือน (card ไม่มีลิงก์) · trail ไม่มีบน site = คำเตือน + step ไม่นับว่าเสร็จ
- **ภาพ:** ต้นฉบับ 4K (422 ไฟล์ **1.3–1.4 GB**) **ไม่ถูกส่ง** — `deploy.sh` อบเป็น WebP เล็กใน bundle (`zone4-slides-web/<หน่วย>.webp` · 475 ไฟล์ **11 MB**) ด้วย PHP+GD ในเครื่อง (ไม่มี GD WebP = หยุดก่อนเชื่อมต่อ) · refresh-only bundle ยังส่ง design/assets เดิมทั้งหมดเหมือนรอบก่อน (292 MB) → รวมเป็น ≈ 303 MB (dry-run: assets 303 MB · media 47 MB · รวม 353 MB — `orchestrator/evidence/zone4slides-1118/deploy-dryrun-staging-refresh-only.log`)
- **คาด `runs[-1]` บน prod (main 6de7487 → รอบนี้ · ตรวจจำลองใน local):** `refresh` = `["2026-11-18-zone4-slides"]` · `created` = `{"timeline_item": 125, "attachment": 475}` · `updated` = `{"slide_reflection": 16}` · `counts.timeline_item` 15 → **140** · `counts.attachment` +475 · `kept_admin` [] · `warnings` [] · รันซ้ำ = `refresh` [] · created/updated ว่าง · บังคับรันซ้ำ (`SH_IMPORT_REFRESH=2026-11-18-zone4-slides`) = แก้ 0 (`skipped.timeline_item` 125) · item ช้าง 15 + หน้า Timeline (`sh_timeline_trail` · reflection) เท่าเดิมทุกค่า (เทียบ dump 15 item) · admin แก้ title / metadata / ภาพบน / ภาพใต้เส้น / Reflection แล้วบังคับรัน = ไม่ทับ (Reflection ต่างจาก seed → `kept_admin` 1) — หลักฐาน `orchestrator/evidence/zone4slides-1118/sim/`
- เวลา: สร้าง 475 attachment + sub-size (SUBSIZES=1) บน host ≈ หลายนาที · ไม่มี timeout ใน wp-cli
- rollback: ไม่ต้องย้อนข้อมูล — `timeline_item` ใหม่ (key `timeline:<trail ≠ elephant>:*`) ลบได้ทีละกลุ่มถ้าจำเป็น · ย้อนโค้ด = ใช้ backup ของ script (slide เป็นข้อมูลเฉยๆ ถ้าโค้ดเก่า ไม่แสดงอะไร)

## รอบ 2026-11-19 (slidecard-1119 · BACKLOG #51 · D62) — ภาพการ์ด Badau (Hornbill 7) ว่าง · refresh step `2026-11-19-badau-card` (`scripts/import/refresh-2026-11-19.php`)
- **สาเหตุ:** `slide-image.php` เดิมรองรับ imageTransform แค่ scale+translate · ภาพบนเส้นของ Badau มีหมุน/เอียง (`top_fit` hornbill order 7) → ครอปตกนอกภาพ → WebP ว่าง 360 ไบต์ที่ prod · แก้: baker รองรับ affine เต็ม (วาดทีละพิกเซลตามความหมาย Figma · ตรงกับ render Figma: ต่าง RGB เฉลี่ย 0.37% · IoU ของวัตถุ 0.998) · transform ที่ไม่หมุนใช้เส้นทางเดิม = **ไบต์เหมือนเดิมทุกไฟล์** (475 หน่วย: 474 เหมือนเดิม · เปลี่ยนเฉพาะ Badau)
- หน่วยภาพที่หมุนได้ชื่อใหม่ (spec มี `"bake":2` → `84b02bb48f6f-b966f701` แทน `-516ccad5`) = attachment ใหม่ · attachment ว่างเดิมไม่ถูกลบ · bundle ยังอบ 475 ไฟล์ (ไฟล์ Badau ใหม่ 12.8 KB)
- step: `timeline_item` hornbill:7 (`timeline:hornbill:7`) `sh_thumbnail` → attachment ใหม่ **เฉพาะเมื่อยังเป็น attachment ที่ importer สร้างด้วย baker เก่า** (key `asset:slide-84b02bb48f6f-516ccad5`) · ค่าอื่น (admin เลือกภาพเอง · ล้างช่อง) = `kept_admin` · ไม่แตะฟิลด์อื่น · **ไม่ต้องส่งโค้ด theme/mu-plugin** (แก้เฉพาะ `scripts/import`) → `--refresh-only` ครั้งเดียว
- **คาด `runs[-1]` บน prod (main 577641d → รอบนี้ · ตรวจจำลองใน local):** `refresh` = `["2026-11-19-badau-card"]` · `created` = `{"attachment": 1}` · `updated` = `{"slide_card_redrawn": 1}` · `kept_admin` [] · `warnings` [] · รันซ้ำ = `refresh` [] · created/updated ว่าง · บังคับรันซ้ำ (`SH_IMPORT_REFRESH=2026-11-19-badau-card`) = แก้ 0 · admin เปลี่ยนภาพเอง = `updated` ว่าง · `skipped.kept_admin_value` 1 (`timeline_item:hornbill:7 sh_thumbnail …`) · fresh import (รัน 2 รอบ) = รอบ 2 แก้ 0 · warnings 0 (หลักฐาน `orchestrator/evidence/slidecard-1119/`)
- หลังรัน: ล้าง cache (script ทำ) · เปิด `/timeline/hornbill/` ชิ้น 7 ต้องเห็นมีดบนเส้น + mini-map · rollback: ตั้ง `sh_thumbnail` ของชิ้นนั้นกลับเป็น attachment เดิมใน wp-admin (ไม่ถูกลบ) หรือใช้ backup ของ script

## รอบ 2026-11-24 (core1124 · D67 · D68(1)(2)(3) · D69) — refresh steps `2026-11-24-fixes` + `2026-11-24-links` (`scripts/import/refresh-2026-11-24.php`)
- **ข้อมูล:** seed `content/seed/pages-1124.json` (`d67` · `zone5_home`) + manifest `drive-1124/*` (`replaces_key`) · seed เดิม (objects/zones) ไม่เปลี่ยน → fresh import เขียนค่าเก่าก่อนแล้ว step แก้ = ทางเดียวกับ prod
- **`2026-11-24-fixes`** (แทนเฉพาะค่าที่ยังเป็น attachment เก่าของ importer · ค่าอื่น = `kept_admin` · attachment เก่าไม่ถูกลบ): D67(1) holy water vessel naga hover (ช่อง trail อื่นของวัตถุ + Zone 2 ช่องของวัตถุ/trail นั้น) → `pages-1124/d67/zone2-serpent-hover-….png` · D67(2) Sulang rooster tile (วัตถุ + Zone 3) → ref `7291ca4a` · D67(4) Sulang **version rooster** วิดีโอทั้งกลุ่ม (webm · hevc · has_alpha · poster) → entry ที่ `replaces_key` = key เดิม (`objects-1124/rooster/sulang-1124.*` · alpha + HEVC) · **hero ของวัตถุ (hornbill) ไม่แตะ** · D67(5) Buffalo-shaped water container hero → `objects-1124/buffalo/…-1124.*` · D67(6) Cannon with dragon motif `sh_detail_bottom_image` (ฟิลด์ใหม่ · เติมเมื่อว่างเท่านั้น) · **D69 (ลบตามสั่ง ไม่มีเงื่อนไข):** `flintlock-firearm` เฉพาะ naga = slot version · slot ช่อง trail อื่น · term naga ของวัตถุ · วัตถุใน `sh_object_order` ของ naga · ช่อง Zone 3 ของวัตถุ+trail naga → แล้วเรียง Zone 3 ตาม Figma (ช่อง 70 → 69 · 83 → 70) **เฉพาะเมื่อช่องต้นทางยังถือวัตถุของ seed** (ไม่ตรง = ช่องที่ลบว่างไว้ · หน้าข้ามช่องว่าง ไม่มีรู · `kept_admin`) · ไม่ลบ post/attachment ใด · slide Zone 4 Serpent #12 คงอยู่ (ลิงก์ไปหน้าวัตถุแบบ Dragon เพราะไม่มี version naga แล้ว)
- **`2026-11-24-links`** (ต้องมีหน้าของ pages1124 ก่อน): เมนู Primary "Museums and Partnership" / "Index" ที่ยังเป็น custom link `#` ของ importer → ลิงก์หน้า (`/museums-and-partnership/` `/index/` · เปิดแท็บเดิม) · ลิงก์ที่ admin ตั้งเอง = `kept_admin` · Zone 5 การ์ด 1–3 + History (`sh_page_history_link` ฟิลด์ใหม่) → `/museum-passport/` `/card-and-art-game/` `/how-big-how-small/` `/shared-histories/` เติมเมื่อว่างเท่านั้น · "Coming soon" การ์ด 1–2 ปิดเมื่อลิงก์เป็นหน้าของ D68 · การ์ด 4 ไม่แตะ · **หน้ายังไม่มี = step ไม่ถูกบันทึกว่าเสร็จ** (ไม่ใช่คำเตือน · `skipped.page_not_yet:<path>`) → รันรอบถัดไปเอง
- ⚠ **ลำดับ:** (1) ส่งโค้ดก่อน `--no-import` (theme: ภาพล่างหน้า detail · ลิงก์ History · footer ใน flow ของ Zone 5 · mu-plugin: ฟิลด์ใหม่ 2 ตัว) (2) `--refresh-only` · step ของ pages1124 (`2026-11-24-pages` สร้างหน้า) ต้องอยู่**ก่อน** `2026-11-24-links` ใน `sh_import_refresh_steps()` — ถ้ากลับลำดับ: รัน `--refresh-only` ซ้ำอีกครั้ง (links จะเสร็จรอบสอง) · `deploy.sh` รับ path ใหม่: ภาพ `pages-1124/d67/<file>` · media `objects-1124/<trail>/<file>` · `zone5/<file>` (เดิม `die` ชื่อไม่ปลอดภัย = deploy ใดๆ หลัง media1124 ไม่ผ่านถ้าไม่มีแก้นี้)
- **คาด `runs[-1]` บน prod (หลัง pages1124 สร้างหน้าแล้ว · ไม่มี admin แก้ค่าเหล่านี้):** `refresh` มี `2026-11-24-fixes` `2026-11-24-links` · `created.attachment` 7 (hover 1 · ภาพล่าง 1 · Sulang webm/hevc/poster 3 · Buffalo webm/poster 2) · `updated` = `d67_tile_hover 1 · d67_zone_tile_hover 1 · d67_tile 1 · d67_zone_tile 1 · d67_version_video 1 · d67_object_video 1 · d67_bottom_image 1 · d69_version_removed 1 · d69_trail_tile_removed 1 · d69_trail_term_removed 1 · d69_trail_order 1 · d69_zone3_slot_removed 1 · d69_zone3_slot_moved 2 · menu_item_link 2 · zone5_link 4 · zone5_soon_off 2` · `kept_admin` [] · `warnings` [] · รันซ้ำ = `refresh` [] (ตัวเลขตรวจจำลองใน local: core1124 รายงาน)
- หลังรัน: Zone 3 = 82 ช่อง (ช่อง 69 betel box · 70 Kalimantan helmet) · `/trail/naga/` 12 ชิ้น ไม่มีปืน · `/object/flintlock-firearm/?sh_trail=naga` = แบบ Dragon · `/zone/zone-2/` hover ช่อง 7 = การ์ดใหม่ · `/object/sulang/?sh_trail=rooster` = ไก่ (alpha) · `/object/sulang/` (hornbill) เดิม · rollback: ค่าเก่าเป็น attachment เดิมที่ยังอยู่ (ตั้งกลับใน wp-admin) · ส่วน D69 คืนได้จาก backup ของ script เท่านั้น

## ขั้นตอน staging (orchestrator)
1. เจ้าของเปิด SSH + เพิ่ม public key (O-6) → `scripts/deploy.sh staging --discover` → ยืนยัน path ที่ siteurl = `https://staging.sharedheritage.net` → `cp scripts/deploy/hosts.env.example scripts/deploy/hosts.env` แล้วใส่ `SH_STAGING_WP_PATH` (+ `SH_PRODUCTION_WP_PATH` ถ้าเห็นในผล discover)
2. `scripts/deploy.sh staging --dry-run` → อ่านแผน → `scripts/deploy.sh staging`
3. เปิด `https://staging.sharedheritage.net/` + ทุก path ใน `docs/smoke-urls` (`SMOKE_BASE=https://staging.sharedheritage.net bash scripts/smoke.sh`) · ดูรายงาน import (`~/sh-deploy/logs/import-staging-*.json` → `runs[-1].warnings` · local fresh import 2026-10-28 = 0 · script พิมพ์ `SH_IMPORT_WARNINGS=<n>` และ exit 4 ถ้า > 0) · ทดสอบ HEVC บน iPhone/Safari (O-5)
4. ส่งลิงก์ให้เจ้าของดู
- staging พัง: รันซ้ำ (idempotent) หรือสร้าง staging ใหม่จาก prod ใน hPanel (staging ไม่มีสำรองอัตโนมัติจาก script)

## ก่อนขึ้น production (checklist ให้ orchestrator)
- [ ] เจ้าของดู staging แล้วตอบ "ใช่" (ชื่อสิ่งที่อนุมัติ + เวลา บันทึกใน LOG) → เขียน `orchestrator/deploy-approved` (ไม่ว่าง)
- [ ] deploy จาก commit ที่ merge แล้ว (tree สะอาด — script บังคับ) · `scripts/deploy.sh production --dry-run` อ่านแผน
- [ ] สำรอง `wp-content` + export DB ของ prod ก่อน — **script ทำเองเป็นขั้นที่ 2** · จด path `ROLLBACK.txt` ที่พิมพ์ออกมา
- [ ] เปลี่ยน theme จาก `hostinger-ai-theme` เป็น `sharedheritage` (O-6 · script ทำในขั้น post) และตรวจ Wordfence / LiteSpeed cache ไม่ทับ (script purge หลัง deploy · ตรวจหน้าใน incognito)
- [ ] ACF ฟรีติดตั้ง+active (script ทำ · ไม่มี ACF เว็บไม่พังแต่แก้ฟิลด์ในกล่องไม่ได้)
- [ ] seed import ทำบน staging ก่อน — prod ที่มีเนื้อหาแล้ว script หยุดเอง (exit 3) · ห้าม import ทับเนื้อหาจริงบน prod โดยไม่ถามเจ้าของ
- [ ] ชั้นพิเศษใน DOD (deploy · role · upload · ข้อมูลส่วนบุคคล) ผ่าน review เต็ม
- [ ] หลังเสร็จ: smoke กับ `SMOKE_BASE=https://sharedheritage.net` · **ลบ `orchestrator/deploy-approved` ทันที**

## Rollback
### production (จากสำรองของ script)
สำรองอยู่ที่ `~/sh-deploy/backups/production-<ts>/` บน server: `db.sql` · `wp-content.tar.gz` · `stylesheet.txt` (theme เดิม) · `ROLLBACK.txt` (คำสั่งชุดนี้พร้อม path จริง)
```bash
ssh -p 65002 -i ~/.ssh/sharedheritage_hostinger u972755030@156.67.222.233
BK=~/sh-deploy/backups/production-<ts> ; WP=<SH_PRODUCTION_WP_PATH>
cd "$WP"
mv wp-content "wp-content.failed-<ts>"              # เก็บของที่ deploy ไว้ตรวจ
tar -xzf "$BK/wp-content.tar.gz" -C "$WP"           # คืน wp-content ทั้งก้อน (theme · mu-plugin · plugins · uploads)
# คืน DB (theme ที่ active เดิม · permalink · ACF · เนื้อหา) — ⛔ ห้าม `wp db import` (proc_open ถูกปิด) → mysql ตรง
DB_NAME=<ดู ROLLBACK.txt> ; DB_CS=<ดู ROLLBACK.txt>
q() { sed 's/[\\"]/\\&/g'; }
CNF="$(mktemp "$BK/.db-cnf.XXXXXX")"               # 600 · รหัสอ่านจาก wp-config ไม่พิมพ์ขึ้นจอ
{ echo '[client]'
  printf 'user="%s"\n' "$(wp --path="$WP" config get DB_USER | q)"
  printf 'password="%s"\n' "$(wp --path="$WP" config get DB_PASSWORD | q)"
  cat "$BK/db-conn.cnf"; } > "$CNF"
mysql --defaults-extra-file="$CNF" --default-character-set="$DB_CS" "$DB_NAME" < "$BK/db.sql"; echo "mysql exit=$?"
rm -f "$CNF"
wp --path="$WP" cache flush
wp --path="$WP" litespeed-purge all || true
# ตรวจหน้าเว็บแล้วค่อยลบ: rm -rf "$WP/wp-content.failed-<ts>"
```
- ถอยแค่ theme (ไม่คืน DB): `wp --path="$WP" theme activate "$(cat "$BK/stylesheet.txt")"` แล้ว purge — mu-plugin ยังอยู่แต่ไม่มีผลกับ theme เดิม
- ถอดแค่โค้ดของเรา: `wp theme activate <เดิม>` → `rm -rf "$WP/wp-content/mu-plugins/sharedheritage-core" "$WP/wp-content/mu-plugins/sharedheritage-core.php"` (เนื้อหาที่ import ยังอยู่ใน DB · CPT ซ่อนเพราะไม่มี mu-plugin)
- `ROLLBACK.txt` ของแต่ละชุดมีคำสั่งชุดนี้พร้อมค่าจริง (WP · BK · TS · DB_NAME · DB_CS) วางทั้งก้อนใน bash ได้
- ไม่มี SSH: hPanel › Files › File Manager (คืน wp-content จาก tar) + hPanel › Databases › phpMyAdmin (import `db.sql`) · หรือ hPanel › Backups (สำรองรายวันของ Hostinger)
- สำรองเก็บบน server (ใช้ quota) — ลบชุดเก่าเมื่อ prod นิ่งแล้ว (`ls ~/sh-deploy/backups`)

### staging
รัน `scripts/deploy.sh staging` จาก commit ก่อนหน้า (idempotent) · หรือ hPanel › WordPress › Staging สร้างใหม่จาก prod
