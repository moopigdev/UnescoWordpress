# MEDIA — WebM + poster + fallback Safari/iOS

เจ้าของ: media-dev · task `media-encode` + `media-hero-frames` · ตัวเลขทุกตัวมาจาก ffprobe/ffmpeg จริง (สร้างอัตโนมัติใน `content/media-manifest.json`)

## วิธีรัน
```bash
bash scripts/media/encode.sh            # encode + poster + fallback + เขียน content/media-manifest.json
FORCE=1 bash scripts/media/encode.sh    # ทำใหม่ทุกไฟล์
```
- ต้นฉบับ: `Unesco/media/src/File Animated/**.webm` (ไม่แตะ · ไม่ commit) → ผล: `Unesco/media/out/` (ไม่ commit)
- ปรับได้ด้วย env: `MEDIA_SRC` `MEDIA_OUT` `LIMIT_BYTES` (default 3000000) `MAXW` (1440) `MAXFPS` (30) `POSTER_AT` (0.35 = ตำแหน่งเฟรม poster) `FALLBACK_FPS` (10)
- สคริปต์: `encode.sh` (WebM เจ้าของ) → เรียก `hero_frames.py` (hero ต่อเฟรม · อ่าน `hero-frames.spec.json`) → `manifest.py` (เขียน manifest รวม) · `SKIP_HERO_FRAMES=1` ข้ามแค่การ encode ต่อเฟรม (manifest ยังรวมครบ 16 รายการจาก spec + ไฟล์ที่มีใน out · ไม่มี sidecar = error) · `HERO_CRF` (24) · `DESIGN_ASSETS` (default `Unesco/design/assets`)
- สร้าง spec ใหม่ (เฉพาะเมื่อ seed/figma เปลี่ยน · ไม่เรียก Figma — อ่าน `design/figma-file.json` ที่ดาวน์โหลดไว้): `python3 -I scripts/media/hero_spec.py > scripts/media/hero-frames.spec.json`
- ต้องมี: ffmpeg (libvpx-vp9 + hevc_videotoolbox = macOS) · cwebp · python3
- รันซ้ำได้ผลเดิม: ข้ามไฟล์ที่ out ใหม่กว่า src · HEVC ไม่ถูกสร้างใหม่ถ้ามีอยู่แล้ว (videotoolbox ไม่ deterministic ระดับไบต์) · manifest ไม่มี timestamp (ทดสอบรัน 2 ครั้ง `diff` ว่าง)
- ชื่อ out = slug ของชื่อไฟล์ (ตัวเล็ก · `-` · ตัด `.webm.webm` ซ้อน) เช่น `walking.webm.webm` → `walking.webm` · `Bas-relief of a procession.webm` → `bas-relief-of-a-procession.webm`

## ขั้นตอนที่สคริปต์ทำ
1. **ตรวจ alpha จริง** — ffprobe บอกแค่ `pix_fmt=yuv420p` + tag `alpha_mode=1` (decoder native ของ ffmpeg ไม่อ่าน alpha plane) → สคริปต์ decode ด้วย `-c:v libvpx-vp9` แล้ววัด alpha ต่ำสุดทุก 0.5 วินาที · **`has_alpha` ใน manifest = มีพิกเซลโปร่งใสจริง (alpha min < 250)** · `alpha_tag` = ติด tag แต่ plane อาจทึบ
2. **encode** — src ≤ 3MB → copy ไม่ re-encode · เกิน → VP9 2-pass, ≤1440 กว้าง, ≤30fps, `-an`, ปรับ bitrate ลง 15% วนจนไม่เกิน 3MB · ถ้าทึบทั้งไฟล์ ทิ้ง alpha plane (`yuv420p`) · ถ้าโปร่งจริง `yuva420p`
3. **poster** — เฟรมที่ 35% ของความยาว · กว้าง ≤640 · WebP q80 (เก็บ alpha)
4. **fallback Safari/iOS** — เฉพาะ `has_alpha`: `<ชื่อ>.hevc.mov` (HEVC-alpha, `hevc_videotoolbox -alpha_quality 0.75 -tag:v hvc1`, 10fps คงความยาวเท่า src) · ไฟล์ทึบ: fallback = poster

## ตารางผล (ขนาดวัดจาก `ls`/ffprobe)
| ไฟล์ out | src (MB) | out (MB) | วิดีโอ out | alpha จริง | fallback | poster (KB) |
|---|---|---|---|---|---|---|
| bas-relief-of-a-procession | 0.71 | 0.71 (copy) | 1440×810 · 8.4s · 12 เฟรม | ✅ | hevc.mov 2.26MB | 76 |
| elephant-and-mahout-kendi | 0.30 | 0.30 (copy) | 1440×1440 · 4.8s · 6 เฟรม | ✅ | hevc.mov 0.55MB | 27 |
| elephant-molar-coconut-grater | 0.13 | 0.13 (copy) | 942×912 · 11.0s · 30 เฟรม | ✅ | hevc.mov 0.39MB | 20 |
| elephant-shaped-containers | 0.25 | 0.25 (copy) | 1440×810 · 9.8s · 14 เฟรม | ✅ | hevc.mov 0.51MB | 8 |
| ganesha | 52.73 | 2.52 | 1440×810 · 30fps · 12.27s (src 2560×1440@60) | ❌ ทึบ (alpha_min 254) | poster | 34 |
| singhasari-ganesha | 10.10 | 2.72 | 1440×810 · 30fps · 10.03s | ❌ ทึบ | poster | 31 |
| tin-ingot-in-the-shape-of-an-elephant | 7.00 | 2.38 | 1440×810 · 30fps (src 60) · 10.03s | ❌ ทึบ | poster | 7 |
| walking | 0.02 | 0.02 (copy) | 1120×630 · 3.85s · 11 เฟรม (20fps container) | ❌ ทึบ (alpha_min 255) | poster | 3 |

คุณภาพไฟล์ที่ถูกบีบ (เทียบ src ย่อเป็น 1440×810 @10fps): ganesha SSIM-Y 0.983 / PSNR-Y 40.0 dB · singhasari SSIM-Y 0.974 / 37.7 dB · tin SSIM-Y 0.9997 / 58.5 dB → ไม่เสียคุณภาพชัดเจน จึงไม่เปิด O-xx

## ข้อจำกัด / ข้อสังเกต
- **ทุกไฟล์ติด tag `alpha_mode=1` แต่มี 4 ไฟล์ที่โปร่งใสจริง** (หมวด 4 ไฟล์แรก) · อีก 4 (ganesha, singhasari, tin, walking) พื้นหลังขาวทึบ ไม่โปร่ง → หน้าเว็บต้องวางบนพื้นขาว/ใกล้ขาว ไม่ใช่พื้นสี (ถ้าต้องการโปร่งใส ต้องขอไฟล์ใหม่จากผู้ทำแอนิเมชัน)
- ไฟล์ src ส่วนใหญ่เป็น **stepped animation**: เฟรมน้อย (6–30 เฟรม) ค้างเฟรมละ 0.7–2.6s · `fps` ใน manifest = `avg_frame_rate` ที่ container ประกาศ (หลอกได้) · ใช้ `frames` + `effective_fps` ดูความจริง
- HEVC-alpha ทดสอบด้วย ffprobe (codec hevc · tag hvc1 · ความยาวตรง src) และ decode ด้วย ffmpeg 8.1 แล้วพบ alpha (composite บนสีม่วงเห็นพื้นหลังโปร่ง ตรงกับ WebM) · **ยังไม่ได้ทดสอบเล่นบน Safari/iOS จริง** (ไม่มีอุปกรณ์) · ffprobe แสดง `pix_fmt=yuv420p` สำหรับ HEVC-alpha ซึ่งปกติ (alpha เป็น auxiliary layer)
- การใช้งานในหน้า: `<video>` ใส่ `<source src=hevc.mov type='video/mp4; codecs="hvc1"'>` **ก่อน** `<source src=.webm type="video/webm">` (Safari เลือกตัวแรกที่เล่นได้) · ใส่ `poster=` เสมอ · ไฟล์ทึบไม่ต้องมี hevc
- iOS ต่ำกว่า 17.4 ไม่เล่น WebM เลย → ไฟล์ทึบจะเห็นแค่ poster (ยอมรับได้ ตามเกณฑ์ DOD C4 ที่เน้นไฟล์ alpha)
- poster เลือกเฟรมอัตโนมัติ 35% — บางไฟล์ (ganesha, singhasari) อยู่กลาง transition เห็นตัวละครซ้อน/จาง · ปรับต่อไฟล์ได้ถ้าจะให้ design เลือกเฟรมเอง (เพิ่ม map ใน `encode.sh` ภายหลัง → DEFERRED)
- (ล้าสมัยแล้ว) วัตถุที่ไม่มี WebM นับแล้ว = 8 ชิ้น และตอบ O-5 ด้วย D13 แล้ว — ดูหัวข้อ media-hero-frames ด้านล่าง


---
# media-hero-frames — hero ต่อเฟรมจาก Figma (D13) สำหรับวัตถุที่ไม่มี WebM จากเจ้าของ

## วัตถุที่ไม่มี WebM (นับจริง: 15 วัตถุ page Final − 7 ที่เจ้าของส่ง = **8**)
จับคู่ WebM เจ้าของ → slug ใน seed (เก็บใน `hero-frames.spec.json` `owner_webm`): bas-relief-of-a-procession → `bas-relief-of-a-royal-or-noble-procession-…` · elephant-shaped-containers → `elephant-shaped-relic-containers` · ที่เหลือชื่อตรง · `walking` → `object_slug: null` + `usage: "home-trails"` (D12)
ไม่มี WebM 8 ชิ้น: wooden-cold-press-cake-molds… · embossed-brass-basin… · elephant-leg-bone · hand-carved-ivory-and-metal-opium-pipe · ivory-fire-piston-ivory-fire-syringe · patola-cloth · pod-duang-stamped… · siwaih

## วิธีต่อเฟรม (`hero_frames.py`)
1. เฟรมต่อวัตถุ = layer ใน hero ที่ **แสดงจริง** (ไม่ `visible:false`) เรียงตามเลขในชื่อ layer · layer opacity 0 (เฟรม 01) นับ · ขนาด = กรอบ hero ใน Figma (§4.8: 1440×810 · patola 1120×730 · leg-bone 1320×742) · patola ครอปตาม `imageTransform` (STRETCH)
2. ภาพต้นฉบับ 4096×2304 RGBA → lanczos ลงขนาด hero → VP9 **10fps CFR · เฟรมละ 0.7s (7 เฟรมวิดีโอ/ภาพ)** · `-an` · 2-pass CRF 24 (วนเพิ่ม CRF ทีละ 3 ถ้าเกิน 3MB) · `yuva420p` ถ้า alpha_min < 250 ไม่งั้น `yuv420p` · `-fflags +bitexact` (webm ไม่มี UID สุ่ม → รัน `FORCE=1` ซ้ำได้ไบต์เดิม ตรวจแล้ว) · loop ได้ (ใช้ `<video loop>`) ความยาว = จำนวนเฟรม × 0.7 เป๊ะ
3. poster = **เฟรมแรก** (≤640 กว้าง WebP q80) · มีเฟรมเดียว = `<slug>.still.webp` (ขนาด hero เต็ม) + poster · fallback Safari/iOS เหมือนเดิม (alpha → `<slug>.hevc.mov` · ทึบ → poster)
4. ตรวจคุณภาพ: ถอดเฟรมกลางแต่ละช่วง 0.7s เทียบภาพต้นฉบับที่ย่อแล้ว (วางบนพื้นขาว) SSIM-Y ต่ำสุดต่อวัตถุ: embossed-brass-basin 0.989 · opium-pipe 0.998 · ivory-fire-piston 0.997 · patola 0.991 · pod-duang 0.9997 · siwaih 0.9995 · cake-molds 0.998 (พิสูจน์ลำดับ/จังหวะเฟรมด้วย)

## ตารางผล (วัดจาก ffprobe/`ls`)
| slug (= ชื่อไฟล์ out) | เฟรม | ต้นฉบับรวม (MB) | out (MB) | วิดีโอ | alpha จริง | fallback | poster (KB) |
|---|---|---|---|---|---|---|---|
| wooden-cold-press-cake-molds-with-elephant-horse-and-fowl-motifs | 12 | 10.95 | 0.43 | 1440×810 · 8.4s · 10fps | ❌ ทึบ | poster | 9.7 |
| embossed-brass-basin-with-mythical-animal-motifs | 15 | 61.37 | 0.22 | 1440×810 · 10.5s | ❌ ทึบ | poster | 7.8 |
| hand-carved-ivory-and-metal-opium-pipe | 6 | 9.63 | 0.17 | 1440×810 · 4.2s | ❌ ทึบ | poster | 7.0 |
| ivory-fire-piston-ivory-fire-syringe | 15 | 20.39 | 0.23 | 1440×810 · 10.5s | ✅ | hevc.mov 0.75MB (10.5s) | 15.9 |
| patola-cloth | 9 (seed นับ 5 — P-301) | 0.39 | 0.21 | 1120×730 · 6.3s | ✅ | hevc.mov 0.77MB (6.3s) | 24.7 |
| pod-duang-stamped-with-the-chakra-and-great-crown-marks-reign-of-king | 15 | 12.93 | 0.47 | 1440×810 · 10.5s | ❌ ทึบ | poster | 7.5 |
| siwaih | 15 | 10.14 | 0.19 | 1440×810 · 10.5s | ❌ ทึบ | poster | 4.6 |
| elephant-leg-bone | 1 (ซ่อน 5 — P-301) | 1.65 | 0.14 (`.still.webp` 1320×742) | **ภาพนิ่ง ไม่มีวิดีโอ** | ✅ (โปร่งใส) | — | 43.3 |

ทุก WebM ≤ 0.48MB (เกณฑ์ 3MB) · ไม่มี O-xx เรื่องขนาด

## manifest (`content/media-manifest.json` — 16 รายการ)
ทุกรายการมี `object_slug` (slug ใน seed · walking = `null`) · `source` (`owner-webm` | `figma-frames`) · `kind` (`video` | `still`) · `usage` (`object-hero` | `home-trails`) · รายการ `figma-frames` มีเพิ่ม `figma_frame_id` `figma_frame_name` `frame_refs[]` `steps` `frame_duration_s` `crf` · `kind: still` → `out: null`, `fallback: null`, ใช้ `still` · รายการ owner-webm 8 รายการเดิมค่าเท่าเดิมทุกฟิลด์ (เทียบก่อน/หลัง · เพิ่มแค่ 4 ฟิลด์ข้างต้น)
การจับคู่วัตถุ → ไฟล์: ใช้ `object_slug` (ไม่ใช่ `id`/ชื่อไฟล์ของ owner-webm 2 ตัวที่ชื่อต่างจาก seed)

## ข้อจำกัด (เพิ่ม)
- ภาพ hero 3 ชุดมี alpha จริง (ivory-fire-piston · patola · leg-bone) — Figma มี SOLID ขาวรองใต้ภาพ → ใช้พื้น `#FFF` หลังวิดีโอ (P-302)
- patola: เฟรม 01 เกือบว่าง (แอนิเมชันทอผ้า) → poster (เฟรมแรกตามสั่ง) แทบไม่เห็นลาย (DEFERRED)
- ตัวเลข `fps`=10 ของ figma-frames เป็น CFR จริง (ต่างจาก owner-webm ที่เป็น VFR stepped: ใช้ `steps` + `frame_duration_s` ดูจำนวนภาพจริง) · เฟรมซ้ำกินไบต์ต่ำมาก
- ไฟล์ out ที่สร้างเพิ่มข้าง WebM: `<slug>.frames.json` (sidecar: alpha ต่อเฟรม · crf — manifest.py อ่าน) · ทั้งหมดอยู่ใน `Unesco/media/out/` ไม่ commit
- ต้องมี `Unesco/design/assets/` (ภาพเฟรม 144 ref · ไม่ commit) ถึงรัน hero_frames.py ได้ · ไม่มี → ใช้ `SKIP_HERO_FRAMES=1` ได้ถ้า `media/out/` มีไฟล์ hero + `<slug>.frames.json` ครบแล้ว (manifest ยังได้ 16 รายการ) · ถ้าไม่มี sidecar manifest.py จะ exit ≠ 0 ไม่ตัดรายการ

## walking (home-trails) — เปลี่ยนเป็นไฟล์ "รอยเท้าเร็วขึ้น" (BACKLOG #5 · task `media-walking-v2` · 2026-11-11)
- ต้นฉบับใหม่ `media/src/drive-2026-11-11/walking-edit-1.webm` (sha256 `a973c118…1559e3`) วางทับ `media/src/File Animated/Homepage/walking.webm.webm` (ตัวเดิม 8.8s เก็บไว้ที่ `media/src/walking-v1-8.8s.webm.bak`) → ชื่อ out/manifest id คงเดิม `walking` · `encode.sh` จึงรันซ้ำได้โดยไม่ต้องแก้สคริปต์ (`SKIP_HERO_FRAMES=1 bash scripts/media/encode.sh`)
- ffprobe/libvpx decode: VP9 · 1120×630 · 3.85s · 11 เฟรมจริง (เฟรมละ 0.35s) · 24,373 B · tag `alpha_mode=1` แต่ alpha plane **ทึบทุกเฟรม (alpha_min 255)** เหมือนตัวเดิม → ตามมาตรฐาน: copy WebM (≤3MB ไม่ re-encode) · **ไม่สร้าง HEVC-alpha** (ไม่มี alpha ให้เก็บ · fallback = poster) · ต้องวางบนพื้นขาว
- poster = เฟรมที่ 35% (1.35s · เห็นรอยเท้าครบหลายแบบ) · 2,764 B · ไบต์เหมือนตัวเดิม (เฟรมนี้เหมือนกันทั้งสองไฟล์)
- ภาพจบไฟล์: รอยเท้าจางลงเกือบหมด (ออกแบบให้ loop ต่อเนื่อง)


---
# media-1117 — วัตถุ 16 trail + ภาพ/GIF Intro (2026-11-17 · D49 · D50 · BACKLOG #29 #30)

ต้นฉบับ (เจ้าของอนุมัติให้ดาวน์โหลด · อ่านอย่างเดียว): `Unesco/media/src/drive-2026-11-17/{animals-webm,introduction}` → ผล `Unesco/media/out/{objects-1117/<trail-slug>/,intro-1117/<chapter-slug>/}` (ไม่ commit) · manifest: เพิ่ม entry ท้าย `content/media-manifest.json` (16 entry เดิมไม่เปลี่ยนไบต์)

## วิธีรัน
```bash
bash scripts/media/encode-1117.sh          # ทำทั้งชุด (วัตถุ 126 + Intro 18) แล้วเพิ่ม/แทน entry 1117 ใน manifest
FORCE=1 bash scripts/media/encode-1117.sh  # ทำใหม่ทุกไฟล์ (HEVC-alpha ไม่ deterministic ระดับไบต์ — ชุดนี้ไม่มีไฟล์ alpha จึงไม่เกิด)
```
- `scripts/media/encode-1117.sh` → `objects_1117.py` · env: `LIMIT_BYTES` (3000000) `MAXW` (1440) `MAXFPS` (30) `POSTER_AT` (0.35) `INTRO_MAXW` (2880) `JOBS` (4) `MEDIA_SRC_1117`
- รันซ้ำได้ผลเดิม: ข้ามไฟล์ที่ out ใหม่กว่า src · manifest ไม่มี timestamp (ทดสอบรัน 2 ครั้ง `cmp` ตรงกัน) · `encode.sh` เดิมรันซ้ำจะคง entry `drive-1117/` `intro-1117/` ไว้ (`manifest.py` เก็บให้ · ทดสอบแล้ว)
- มาตรฐาน = เดียวกับชุดช้าง: src ≤ 3MB และกว้าง ≤ 1440 → copy ไม่ re-encode · ไม่งั้น VP9 2-pass `-an` ≤ 1440 กว้าง ≤ 30fps ≤ 3MB · poster เฟรม 35% WebP q80 กว้าง ≤ 640 · alpha จริง (decode libvpx-vp9 วัด alpha min < 250) → `.hevc.mov` (hevc_videotoolbox) · ทึบ → fallback = poster

## key + ชื่อไฟล์
- manifest `id` = `key` = `drive-1117/<โฟลเดอร์ trail>/<ชื่อไฟล์ต้นฉบับ>` ตรงตัวอักษร (รวม NBSP · ช่องว่างคู่ · Đ) = path ใต้ `animals-webm/` · เพิ่ม `key_normalized` (NFKC · NBSP/ช่องว่างซ้ำ → 1 ช่อง · ตัดช่องว่างก่อน `.webm`) สำหรับจับคู่แบบทน · Intro: `intro-1117/<โฟลเดอร์>/<ชื่อไฟล์>`
- ชื่อ out = ASCII kebab-case · `Đ→d` · ตัด `'`/`’` (`Iban’s` → `ibans`) · อักษรไทยตัดทิ้ง (`tin ingots ไก่` → `tin-ingots`) · `พิมพ์เค้กม้า` ไม่มี ASCII → ตั้งเป็น `horse-cake-mold` (ตัดสินเอง)
- **basename ไม่ซ้ำทั้ง media/out** (importer เดิมหาไฟล์จาก `media/out/<basename>` และใช้ `media:<basename>` เป็น import key): ชื่อที่ซ้ำข้าม trail หรือซ้ำไฟล์เดิม → ต่อท้าย `-<trail-slug>` ทุกตัวที่ซ้ำ (เช่น `lacquered-ceremonial-vessel-lion`) · Intro ชื่อซ้ำข้ามบท → ต่อท้าย `-1-2`/`-1-3`
- trail-slug ตาม `content/seed/trails.json`: Chicken&Rooster→`rooster` · Serpent→`naga` · Waterbird→`water-bird` · ที่เหลือชื่อโฟลเดอร์ตัวเล็ก
- entry วัตถุ: รูปแบบเดิม (`src out poster fallback bytes src_bytes poster_bytes duration_s width height fps frames effective_fps has_alpha alpha_tag alpha_min_src alpha_min_out src_* within_limit` — import ใช้อยู่) + `key key_normalized trail trail_slug source:"drive-2026-11-17" src_has_audio encode src_content_md5 src_sha256 dup_of` · `object_slug: null` (design-dev/core จับคู่ด้วย `key`) · `usage: "object-hero"`

## ผล: วัตถุ 126 ไฟล์ (ตัวเลขจาก ffprobe/`ls`)
- ต้นฉบับทั้งหมด: VP9 `yuv420p` · **ไม่มี tag `alpha_mode` และ alpha plane ทึบทั้ง 126 ไฟล์ (alpha_min = 255 ทุกไฟล์ วัดด้วย libvpx-vp9 ทุก 0.5s)** → ไม่มี HEVC-alpha · fallback ทุกไฟล์ = poster (type `poster-only`) · ต้องวางบนพื้นขาว/ใกล้ขาวเหมือนชุดช้างที่ทึบ · ไม่มีเสียง (src_has_audio = false ทุกไฟล์)
- ขนาดเฟรม: 1440×810 เป็นส่วนใหญ่ · แปลก: 1440×808 ×2 · 1410×808 ×2 · 1440×792 ×2 · 1440×858 · 1440×958 · 1440×960 · 1440×966 · **456×810 ×1** · 1920×1080 ×3 (ย่อเป็น 1440×810) · fps container 1.25–20 (stepped animation เหมือนเดิม — ดู `frames`/`effective_fps`) · ความยาว 2.4–20.4s
- ไฟล์ใหญ่สุด 1.14MB (Turtle/Koffo Cloth) → **ทุกไฟล์ ≤ 3MB ไม่มีเรื่องขนาด ไม่เปิด O-xx**
- re-encode เฉพาะ 3 ไฟล์ที่ src กว้าง 1920: `Chicken&Rooster/Ayam-Ayam Bernaga` · `Dragon/Ayam-Ayam Bernaga` (0.280→0.241MB) · `Dragon/Cannon with dragon motif` (0.085→0.062MB) · เพดานบิตเรต = บิตเรตของ src (ไม่ให้ใหญ่กว่า src) · SSIM(All) vs src ย่อ 1440×810: 0.996 / 0.998 · ที่เหลือ 123 ไฟล์ copy
- ถอดรหัสครบทุกไฟล์ out ด้วย libvpx-vp9 ไม่มี error · ไฟล์ซ้ำ (decode แล้วเฟรมเหมือนกัน · ต่างแค่ UID ของ mux): 6 คู่ — ดู `dup_of` ใน manifest (ไม่ตัดทิ้ง: แต่ละ trail ถือไฟล์ของตัวเอง) · ชื่อเดียวกันแต่เนื้อหาต่าง (คนละแอนิเมชัน): Turtle/Waterbird Dragon-head-tortoise · Chicken/Seashell Mother of Pearl · Phoenix/Bird Pending belt buckle · Lion/Serpent Embossed brass basin · Buffalo/Lion/Seashell Lacquered vessel · Garuda/Horse Liturgical pulpit covers · Phoenix vs Chicken/Dragon Rooster-headed brass · Đông Sơn drum (Waterbird/Seashell)

| trail (โฟลเดอร์ → slug) | ไฟล์ | src (MB) | out (MB) | alpha จริง | fallback | poster (KB รวม) |
|---|---|---|---|---|---|---|
| Bird → `bird` | 8 | 2.42 | 2.42 | 0 | poster ×8 | 238 |
| Buffalo → `buffalo` | 6 | 1.09 | 1.09 | 0 | poster ×6 | 60 |
| Chicken&Rooster → `rooster` | 11 | 1.66 | 1.62 | 0 | poster ×11 | 94 |
| Deer → `deer` | 4 | 0.20 | 0.20 | 0 | poster ×4 | 21 |
| Dragon → `dragon` | 10 | 1.84 | 1.78 | 0 | poster ×10 | 109 |
| Fish → `fish` | 8 | 1.06 | 1.06 | 0 | poster ×8 | 53 |
| Garuda → `garuda` | 5 | 2.27 | 2.27 | 0 | poster ×5 | 183 |
| Hornbill → `hornbill` | 7 | 0.87 | 0.87 | 0 | poster ×7 | 56 |
| Horse → `horse` | 7 | 1.70 | 1.70 | 0 | poster ×7 | 180 |
| Lion → `lion` | 6 | 1.56 | 1.56 | 0 | poster ×6 | 62 |
| Makara → `makara` | 3 | 0.53 | 0.53 | 0 | poster ×3 | 31 |
| Phoenix → `phoenix` | 8 | 1.67 | 1.67 | 0 | poster ×8 | 176 |
| Seashell → `seashell` | 14 | 2.41 | 2.41 | 0 | poster ×14 | 204 |
| Serpent → `naga` | 13 | 2.54 | 2.54 | 0 | poster ×13 | 187 |
| Turtle → `turtle` | 5 | 1.47 | 1.47 | 0 | poster ×5 | 130 |
| Waterbird → `water-bird` | 11 | 1.78 | 1.78 | 0 | poster ×11 | 123 |
| **รวม** | **126** | **25.07** | **24.97** | **0** | poster ×126 | 1914 |

รายไฟล์ทั้ง 126 (key · ขนาด · ความยาว · เฟรม · out) อ่านจาก `content/media-manifest.json` (`jq '.files[]|select(.id|startswith("drive-1117/"))'`) · ตัวอย่าง: `drive-1117/Turtle/Koffo Cloth.webm` → `media/out/objects-1117/turtle/koffo-cloth.webm` + `.poster.webp`

## เพิ่มไฟล์ Makara 2 ไฟล์ (makarawebm-1117 · BACKLOG #33 · อัปโหลด Drive 15:21/15:26 · ดาวน์โหลด 16:13)
ต้นฉบับ: `media/src/drive-2026-11-17/animals-webm/Makara/{Saltwater crocodile skull,Sungai Mas makara}.webm` (อ่านอย่างเดียว) → `media/out/objects-1117/makara/` · รัน: `ONLY="Makara/Saltwater crocodile skull.webm|Makara/Sungai Mas makara.webm" bash scripts/media/encode-1117.sh` (env `ONLY` ใหม่ — ทำเฉพาะไฟล์ที่ระบุ · ไม่แตะ Intro · entry อื่นคงไบต์เดิม · คำนวณ `dup_of` ใหม่ทั้งชุดด้วยกติกาเดิม · รันซ้ำได้ผลเดิม)
- **สองไฟล์นี้ต่างจาก 126 ไฟล์ก่อนหน้า: มี alpha จริง** — ffprobe: VP9 `yuva420p` · tag `alpha_mode=1` · วัด alpha min = 0 ทั้งต้นฉบับและ out (libvpx-vp9 ทุก 0.5s) → เป็นไฟล์ alpha ชุดแรกของรอบ 2026-11-17 · ต้องมี fallback Safari/iOS (DOD C4) → `.hevc.mov` (HEVC-alpha `hevc_videotoolbox -alpha_quality 0.75 -tag:v hvc1` 10fps · คงความยาว 3.6s) + poster
- ประวัติ: 1440×810 · 5/3 fps (6 เฟรม · เฟรมละ 0.6s = stepped เหมือนชุดอื่น) · 3.6s · ไม่มีเสียง · ≤ 3MB → copy ไม่ re-encode (ตามมาตรฐาน) · ไม่ซ้ำกับไฟล์อื่น (`dup_of: null`)
- poster = เฟรม 35% WebP q80 กว้าง 640 (alpha_q 90 · เก็บพื้นโปร่ง) · ดูด้วยตาแล้ว ตัวละครชัด
- HEVC-alpha: ffprobe เห็น codec `hevc` tag `hvc1` `yuv420p` 1440×810 10fps 3.6s (ffprobe ไม่แสดง alpha layer ของ HEVC — ตรวจทางอ้อมแทน: encode ตัวเดียวกันแบบไม่มี alpha ได้ 139,479 B เทียบกับ 218,571 B ที่ใส่ alpha → มี alpha layer จริง · ยังไม่ได้เล่นใน Safari จริง)

| key (หลัง `drive-1117/Makara/`) | ก่อน (MB) | หลัง (MB) | alpha | fallback | poster (KB) | out |
|---|---|---|---|---|---|---|
| Saltwater crocodile skull.webm | 0.126 (125,722 B) | 0.126 (copy) | จริง (min 0) | `.hevc.mov` 192,120 B | 16.3 | `objects-1117/makara/saltwater-crocodile-skull.{webm,poster.webp,hevc.mov}` |
| Sungai Mas makara.webm | 0.164 (164,397 B) | 0.164 (copy) | จริง (min 0) | `.hevc.mov` 218,571 B | 11.9 | `objects-1117/makara/sungai-mas-makara.{webm,poster.webp,hevc.mov}` |

ตารางสรุป trail ด้านบนนับเฉพาะ 126 ไฟล์รอบแรก — รวมหลังเพิ่ม: 128 ไฟล์ · Makara 5 ไฟล์ (alpha จริง 2 · fallback HEVC 2 · poster ×3 + ×2)

## ผล: Intro (`media/out/intro-1117/<chapter>/`) — 18 ไฟล์ ต้นฉบับ 30.68 MB → 4.40 MB
- **ภาพนิ่ง (PNG/JPG 11 ไฟล์ → WebP)**: กว้าง ≤ 2880 (= 2× 1440 · คงสัดส่วน · ไม่ขยาย) · lossy q82 `alpha_q` 95 (PNG มี alpha ทุกไฟล์ · JPG ไม่มี) · ทดลองแล้ว lossless 0.5–1.1MB/ไฟล์ vs lossy 0.28–0.46MB → lossy · แหล่งที่เป็น sRGB/ไม่ติด profile จึงไม่ต้องฝัง ICC · entry `kind:"still"` `out:null` `still:<path>` (รูปแบบเดียวกับ still ของ elephant-leg-bone)
- **GIF 4 ไฟล์ → animated WebP** (`gif2webp -mixed -q 80 -m 6`) · `kind:"animation"` · `out` = `.webp` (ใช้ใน `<img>` เหมือน GIF ไม่ต้อง JS) · `poster` = เฟรมแรก (WebP กว้าง ≤ 1440) · เหตุผลที่ไม่ใช้วิดีโอ: GIF มีพื้นโปร่งใส (GCE transparency) → WebM alpha เล่น Safari ไม่ได้ · animated WebP รองรับ alpha และ Safari 14+/iOS 14+ · เล็กกว่า GIF 2.7–3.9× · จังหวะเฟรมคงเดิม (330ms/เฟรม · farmer 250ms) · วนไม่จบ (loop 0) · จำนวนเฟรมเท่าต้นฉบับ
- ข้อจำกัด: Safari < 14 / iOS < 14 ไม่เล่น animated WebP → เห็น poster (ยอมรับ ระดับเดียวกับ WebM iOS < 17.4 ของชุดช้าง) · `Intro logo.png` อยู่ 2 บท + `1.1People and Place-01.png` เป็นไฟล์เดียวกัน (sha256 เท่ากัน) → out แยกต่อบท (93KB ต่อไฟล์)

| key (หลัง `intro-1117/`) | ประเภท | src (KB) | out (KB) | ขนาด out | เฟรม |
|---|---|---|---|---|---|
| 1.1 People and Place/1.1People and Place-01.png | ภาพนิ่ง WebP | 218 | 93 | 2617×2486 | 1 |
| 1.1 People and Place/1.1People and Place-02.png | ภาพนิ่ง WebP | 520 | 327 | 2880×2132 | 1 |
| 1.1 People and Place/1.1People and Place-03.png | ภาพนิ่ง WebP | 264 | 110 | 2617×2486 | 1 |
| 1.1 People and Place/Boat.gif | animated WebP | 154 | 56 | 1920×1080 | 6 |
| 1.1 People and Place/Hae Nang Maew.gif | animated WebP | 856 | 232 | 1920×1080 | 6 |
| 1.1 People and Place/map1.1 people place.gif | animated WebP | 2639 | 681 | 1920×1080 | 13 |
| 1.2 Early Centres of Power/1.1People and Place-05.png | ภาพนิ่ง WebP | 886 | 249 | 2880×1116 | 1 |
| 1.2 Early Centres of Power/1.1People and Place-06.png | ภาพนิ่ง WebP | 409 | 162 | 2880×1332 | 1 |
| 1.2 Early Centres of Power/1.1People and Place-07.png | ภาพนิ่ง WebP | 88 | 69 | 2777×3372 | 1 |
| 1.2 Early Centres of Power/1.2 power.png | ภาพนิ่ง WebP | 3372 | 279 | 2880×1620 | 1 |
| 1.2 Early Centres of Power/Intro logo.png | ภาพนิ่ง WebP | 218 | 93 | 2617×2486 | 1 |
| 1.3 Rice and Spice_ Platforms of Interconnection/1.3 Rice and Spice-farmer.gif | animated WebP | 1291 | 364 | 1920×1080 | 7 |
| 1.3 Rice and Spice_ Platforms of Interconnection/Chicken1.3.png | ภาพนิ่ง WebP | 937 | 461 | 2880×1112 | 1 |
| 1.3 Rice and Spice_ Platforms of Interconnection/Intro logo.png | ภาพนิ่ง WebP | 218 | 93 | 2617×2486 | 1 |
| 1.3 Rice and Spice_ Platforms of Interconnection/Map 1.3 Environment.jpg | ภาพนิ่ง WebP | 7847 | 281 | 2880×1620 | 1 |
| 1.3 Rice and Spice_ Platforms of Interconnection/PAWANG.png | ภาพนิ่ง WebP | 234 | 302 | 2617×3108 | 1 |
| 1.4 Animals, Folklore, and Ecological Stewardship/1.1Animals.png | ภาพนิ่ง WebP | 3413 | 288 | 2880×1008 | 1 |
| 1.4 Animals, Folklore, and Ecological Stewardship/map1.4.jpg | ภาพนิ่ง WebP | 7106 | 245 | 2880×1620 | 1 |

## ข้อควรระวังสำหรับผู้ใช้ manifest (core-1117)
- **importer เดิมหาไฟล์จาก `media/out/<basename ของ out/poster/still>` (แบนโฟลเดอร์)** แต่ชุดนี้อยู่ใต้ `objects-1117/<trail>/` · `intro-1117/<บท>/` ตามที่สั่ง → ต้องให้ importer ใช้ path จาก manifest (`media/out/...` ต่อจาก `Unesco/`) หรือเปิด P-303 ในไฟล์ PENDING · basename ทุกไฟล์ไม่ซ้ำกันทั้ง `media/out` แล้ว (ตรวจแล้ว) จึงแบนโฟลเดอร์ได้ถ้าเลือกทางนั้น
- `kind:"animation"` เป็นค่าใหม่ (importer เดิมรู้แค่ `video`/`still`) · ใช้ `out` + `poster` ได้เหมือน video แต่ไม่มี HEVC · แสดงด้วย `<img src=out>` ไม่ใช่ `<video>`
- ยังไม่ได้ทดสอบเล่นในเบราว์เซอร์จริง (Chrome/Safari) — ตรวจด้วย ffmpeg decode ทั้ง 126 ไฟล์ + webpmux (เฟรม/ดีเลย์/loop) + ดู poster/ภาพ Intro ด้วยตา

---
# media1124 — WebM 2 ชิ้น + Passport GIF + ไฟล์ดาวน์โหลด Zone 5 (2026-11-24 · D67(4)(5) · D68(4)(5)(6)(7))

ต้นฉบับ (เจ้าของอนุญาตดาวน์โหลด · อ่านอย่างเดียว): `Unesco/media/src/2026-11-24/` → ผล `Unesco/media/out/{objects-1124,zone5}/` (ไม่ commit) · manifest: เพิ่ม 16 entry `drive-1124/*` ท้าย `content/media-manifest.json` (162 entry เดิมไม่เปลี่ยนไบต์ · ตรวจแล้ว)

## วิธีรัน
```bash
bash scripts/media/encode-1124.sh          # → scripts/media/zone5_1124.py · FORCE=1 ทำใหม่ · GIF_W (620) LIMIT_BYTES (3000000)
```
รันซ้ำได้ผลเดิม (manifest `cmp` ตรงกัน · ไม่มี timestamp · HEVC-alpha ไม่ถูกสร้างใหม่ถ้ามีอยู่) · script คัดลอก STL/PDF/PNG ไบต์ต่อไบต์ (ตรวจ sha256 ต้นฉบับ = out) และอ่านหัวไฟล์เท่านั้น ไม่เปิด/ไม่รัน

## WebM 2 ไฟล์ (วัดจาก ffprobe + decode libvpx-vp9 ทุก 0.5s)
| key | ก่อน (ของเดิมที่แทน) | ใหม่ | alpha จริง | out / fallback / poster |
|---|---|---|---|---|
| `drive-1124/Sulang.webM.webm` → `object_slug: null` · `replaces_key: drive-1117/Chicken&Rooster/Sulang.webm` · trail `rooster` | `drive-1117/Chicken&Rooster/Sulang.webm` 134,239 B · 9.6s · 12 เฟรม · ทึบ | 181,606 B · 1440×810 · 20fps container (stepped) · 6.6s · 12 เฟรม · VP9 · ไม่มีเสียง | **✅ มี (alpha_min 0 · src = out)** · tag `alpha_mode=1` | copy ไม่ re-encode (≤3MB) → `objects-1124/rooster/sulang-1124.webm` · **`sulang-1124.hevc.mov` 499,834 B** (HEVC-alpha hvc1 · 10fps · 6.6s) · poster 5,748 B |
| `drive-1124/Buffalo(Buffalo-shaped Water Container).webm` → `object_slug: buffalo-shaped-water-container` · trail `buffalo` | `drive-1117/Buffalo/Buffalo-shaped water container.webm` 62,400 B · 6.6s · 12 เฟรม · ทึบ | 51,568 B · 1440×810 · 5/3 fps (stepped) · 7.2s · 12 เฟรม · VP9 · ไม่มีเสียง | ❌ ทึบ (alpha_min 255 · tag `alpha_mode=1` แต่ plane ทึบ) | copy → `objects-1124/buffalo/buffalo-shaped-water-container-1124.webm` · fallback = poster (7,148 B) |
- เนื้อหาดูด้วยตา (contact sheet): Sulang ใหม่ = ไก่ตัวผู้ (ภาพสี) → เส้นร่าง → เงาช้างบนฝา → หม้อ 3 ช่วง (**เปลี่ยนจากนกเงือกของเดิม**) บนพื้นโปร่งใส · Buffalo ใหม่ = เส้นร่างควาย → ภาชนะ → น้ำไหล (วนจบที่เส้นร่าง)
- ชื่อ out ลงท้าย `-1124` เพื่อให้ basename ไม่ซ้ำทั้ง `media/out` (importer ใช้ `media:<basename>` เป็น key) · ใช้ path จาก manifest (`media/out/objects-1124/<trail>/…` · 3 ชั้นตามที่ importer รับ)
- **Buffalo** entry ใหม่มี `object_slug: buffalo-shaped-water-container` (วัตถุนี้อยู่ trail เดียว) — `sh_import_object_hero_entry()` เลือก entry แรกที่ `object_slug` ตรง → ชนะ entry เดิม `drive-1117/Buffalo/…` (ที่ `object_slug: null`) · **Sulang entry ใหม่ `object_slug: null` โดยตั้งใจ**: importer ใส่ `object_slug` เป็น hero ระดับวัตถุ ซึ่งของ `sulang` เป็นของ hornbill (primary) → จะทำให้ hornbill ได้ไก่ใหม่ (ผิด) · ให้ผูก rooster ผ่าน `replaces_key` (`drive-1117/Chicken&Rooster/Sulang.webm`) ใน refresh step · hornbill คง `drive-1117/Hornbill/Sulang.webm` · `replaces_key` = key ของเดิมที่ถูกแทน (ไม่ลบ entry เดิม)
- HEVC-alpha ตรวจด้วย ffprobe (codec hevc · tag hvc1 · 1440×810 · 10fps · duration 6.6s = WebM) · ffprobe ไม่แสดง alpha layer · **ยังไม่ได้เล่นใน Safari/iOS จริง** (เหมือนรอบก่อน)
- ⚠️ Sulang เป็นไฟล์ alpha จริง (ของเดิมทึบ) → หน้าที่แสดงต้องใช้ `<source hevc.mov>` ก่อน `<source webm>` + poster (วิธีเดียวกับ Makara)
- seed: `sulang` อยู่ 2 trail (`hornbill` + `rooster` · `hero_video_by_trail`) · orchestrator ตัดสินตาม D67(4): เปลี่ยน **เฉพาะ rooster** · hornbill คงเดิม (ไฟล์ใหม่เป็นไก่ ของเดิมเป็นนกเงือก) → P-430 ปิดแล้ว

## Passport-fix.gif (D68(4) ปก 5.1)
| | ก่อน | หลัง |
|---|---|---|
| `zone5/passport-fix.gif` | 1,783,300 B · 1240×1748 · 10 เฟรม · 33cs/เฟรม · loop 0 | **896,376 B** · 620×874 · 10 เฟรม · 33cs/เฟรม · loop 0 |
| `zone5/passport-fix.webp` (animated WebP · ทางเลือก) | — | 245,918 B · 620×874 · 10 เฟรม · 330ms/เฟรม · loop 0 |
| `zone5/passport-fix.poster.webp` (เฟรมแรก) | — | 26,816 B |
- ลำดับ/จังหวะเฟรมไม่เปลี่ยน: script `assert` จำนวนเฟรม · ดีเลย์ทุกเฟรม (33cs) · loop ตรงต้นฉบับ (WebP: 330ms ×10 · loop 0) · เห็นลำดับสี 10 เฟรมด้วยตา (น้ำตาล→…→เทา Bangkok)
- เหตุที่ย่อเป็น 620 กว้าง: ช่องแสดงใน Figma 551×384 → ปกแนวตั้งสูง ~384px · 874px = ~2.3× (พอสำหรับ retina 2×) · ต้นฉบับ 4.5×
- คุณภาพ: PSNR ต่อเฟรมเทียบต้นฉบับ (ย่อ lanczos ที่ขนาดเดียวกัน) ต่ำสุด **44.9 dB** · เฉลี่ย 47.9 dB (script assert ≥ 40) · ลอง palette แบบ `stats_mode=diff` แล้ว (838–952KB) เฟรมสุดท้ายสีพื้นเพี้ยน 28.5 dB → ใช้ `full` (GIF ที่ palette ต่อเฟรมได้ ~57 dB แต่ 1.37MB เกินเกณฑ์ 1MB จึงไม่ใช้)
- ต้นฉบับไม่มีพิกเซลโปร่งใสจริง (alpha_min 255 แม้ GIF มี flag transparency) → script assert ไม่ให้ใช้กับ GIF ที่มี alpha
- manifest: `kind:"animation"` `format:"gif"` `out` = GIF · `alt` = animated WebP (Safari 14+/iOS 14+) · `poster` · `usage:"zone5-passport-cover"` · ยังไม่ได้ทดสอบเล่นในเบราว์เซอร์จริง
- ปัญหาเล็ก: การ์ดบนหน้าหลัก Zone 5 ใช้ภาพอื่น (Figma) ไม่ใช่ GIF นี้ — ไม่แตะ

## ไฟล์ดาวน์โหลด `media/out/zone5/` (manifest `kind:"download"` · `usage:"zone5-download"` · ฟิลด์ `src_name` `out_name` `bytes` `sha256` `category` `mime` `used_in` `format_detail`)
| ชื่อเดิม | ชื่อใหม่ (URL-safe) | bytes | หมวด | ใช้ใน | sha256 (12 ตัวแรก) | รูปแบบจริง (อ่านหัวไฟล์) |
|---|---|---|---|---|---|---|
| 3d/Kalakati.stl | kalakati.stl | 1,996,984 | stl | 5.3 | 0677182c3192 | binary 39,938 tri |
| 3d/Phra Upagutta enshrined in a conch shell.stl | phra-upagutta-enshrined-in-a-conch-shell.stl | 1,999,384 | stl | 5.3 | f52616f5ad2b | binary 39,986 tri |
| 3d/Quail-shaped silver casket.stl | quail-shaped-silver-casket.stl | 3,998,034 | stl | 5.3 | 9b07854f3057 | binary 79,959 tri |
| 3d/Rooster Tin ingots.stl | rooster-tin-ingots.stl | 3,997,284 | stl | 5.3 | 0291c2b928a4 | binary 79,944 tri |
| 3d/Zoomorphic lime container.stl | zoomorphic-lime-container.stl | 3,992,084 | stl | 5.3 | eb188398c838 | binary 79,840 tri |
| postcards/Learning Card A.pdf … G.pdf | learning-card-a.pdf … learning-card-g.pdf | 3,246,336 · 1,790,600 · 984,401 · 871,733 · 478,348 · 2,005,404 · 1,732,009 | pdf | 5.5 | ดู manifest | PDF-1.7 ทั้ง 7 |
| (A5)draw your artefact.png | a5-draw-your-artefact.png | 84,276 | png-template | 5.2 | d0c95ee07393 | PNG 1748×2481 (A5 @300dpi) |
- ไม่ re-encode/ไม่แปลงอะไร (ไบต์เหมือนต้นฉบับ · sha256 ตรวจ) · STL 3 ไฟล์ ≈ 4.0MB และ PDF A 3.2MB เกิน 3MB แต่เกณฑ์ 3MB ใช้กับ WebM — ไฟล์ดาวน์โหลดคงไว้ตามที่ลูกค้าให้ (D68) · หอยสังข์ใช้ `phra-upagutta-enshrined-in-a-conch-shell.stl` (ตาม D68(6)) · **ไม่มี STL ของควาย** (D68(6) รู้แล้ว) · ไม่ได้เปิด PDF/STL ดูเนื้อหา (ตรวจหัวไฟล์ + จำนวน triangle ตรงขนาดไฟล์)
- ชื่อ STL ใช้ทำข้อความ "Create your own ___ at life-size" (D68(6)) ได้จาก `src_name` ใน manifest

---
# media55 — PDF 28 ไฟล์ของหน้า 5.5 Teaching Package (2026-11-25 · D74)

ต้นฉบับ (เจ้าของอนุญาตดาวน์โหลด · อ่านอย่างเดียว): `Unesco/media/src/2026-11-25/shared-histories/` (28 PDF ใน 7 โฟลเดอร์ · `5.4 Web text Shared Histories SEA.docx` ไม่ใช่งานนี้ · ข้าม) → ผล `Unesco/media/out/zone5-55/<กลุ่ม>/<ชื่อ>.pdf` (ไม่ commit · รวม TOT B) · manifest: เพิ่ม 28 entry `drive-1125/sh55/<กลุ่ม>/<ชื่อ>` ท้าย `content/media-manifest.json` (178 entry เดิมไม่เปลี่ยนไบต์ · ตรวจแล้ว) · out = ไบต์เดียวกับต้นฉบับ (sha256 ตรง) ยกเว้น 5 ไฟล์ที่ลดแล้ว (media55b ด้านล่าง · เจ้าของเลือก P-495)

## วิธีรัน
```bash
bash scripts/media/encode-1125.sh     # → scripts/media/sh55_1125.py · FORCE=1 คัดลอกใหม่ · ต้องมี pdfinfo/pdfdetach (poppler)
```
รันซ้ำได้ผลเดิม (manifest `cmp` ตรงกัน · ไม่มี timestamp) · script `assert` ว่ารายการ PDF ใน src = รายการใน script (28) · หยุดถ้าไฟล์ใดไม่ใช่ `%PDF-` หรือพบ JavaScript/EmbeddedFile/Launch/OpenAction/AA/SubmitForm/RichMedia/Encrypt · ไม่เปิด/ไม่รัน/ไม่แก้ PDF

## ฟิลด์ manifest (ต่อไฟล์)
`kind:"download"` `category:"pdf"` `usage:"sh55-teaching-package"` `source:"drive-2026-11-25"` · `group` (`units` · `teachers-guide` · `translations/<ภาษา>` · `childrens-books`) · `role` (`unit` · `teacher-guide` · `intro-lesson` · `childrens-book`) · `unit` (1–4/null) · `title` · `lang` (`en` `id` `km` `th` `vi`) · `lang_name` · `src_name` (path ใน Drive ใต้ shared-histories) · `out` · `out_name` · `bytes` · `sha256` · `size_mb` (MB = 1,000,000 B ปัด 1 ตำแหน่ง) · `size_label` (`"PDF · 129.3 MB"` ไว้แสดงตรง ๆ) · `pages` · `page_size` · `format_detail` (`%PDF-1.x`) · `producer` · `security{}` (`javascript`/`embedded_files`/`launch`/`open_action`/`encrypted` = false ทุกไฟล์ · `acroform` · `uri_links` · `link_hosts` · `file_scheme_links`)
admin เปลี่ยนไฟล์ (D74) → `size_label`/`pages` ต้องคำนวณใหม่จากไฟล์ที่อัปโหลด (wp-dev) — ค่าใน manifest คือของ seed เริ่มต้นเท่านั้น

## ตาราง (วัดจาก ls/pdfinfo จริง · sha256 12 ตัวแรก · ชื่อเต็มใน manifest)
| กลุ่ม | ชื่อใหม่ | ชื่อเดิม (ใต้ shared-histories) | ภาษา | bytes | MB | หน้า | sha256 |
|---|---|---|---|---|---|---|---|
| units | `unit-1-people-and-places-en.pdf` | 1. ABOUT and 3. UNITS/Unit 1_People and Places EN.pdf | en | 28,852,103 | 28.9 | 100 | 10026b24a929 ⚠ลดแล้ว |
| units | `unit-2-early-centres-of-power-en.pdf` | 1. ABOUT and 3. UNITS/Unit 2_Early Centres of Power EN.pdf | en | 15,345,890 | 15.3 | 80 | f29d213e2ad7 ⚠ลดแล้ว |
| units | `unit-3-rice-and-spice-en.pdf` | 1. ABOUT and 3. UNITS/Unit 3_Rice and Spice EN.pdf | en | 21,684,775 | 21.7 | 202 | e4d48bb3d88c ⚠ลดแล้ว |
| units | `unit-4-envisioning-southeast-asia-en.pdf` | 1. ABOUT and 3. UNITS/Unit 4_Envisioning Southeast Asia EN.pdf | en | 17,772,929 | 17.8 | 198 | d2ef7e9a60cd ⚠ลดแล้ว |
| teachers-guide | `intro-lesson-en.pdf` | 2. TEACHER_S GUIDE/Intro Lesson EN.pdf | en | 4,053,679 | 4.1 | 13 | a372d0dafc35 |
| teachers-guide | `teacher-guide-en.pdf` | 2. TEACHER_S GUIDE/Teacher Guide EN.pdf | en | 8,416,535 | 8.4 | 84 | 87591e82d40c ⚠ลดแล้ว |
| translations/indonesian | `teacher-guide-indonesian.pdf` | 4.1 Indonesia/Teacher Guide_Indonesian.pdf | id | 2,342,273 | 2.3 | 89 | 07995ce4e53a |
| translations/indonesian | `unit-1-indonesian.pdf` | 4.1 Indonesia/Unit 1_Indonesian.pdf | id | 5,524,772 | 5.5 | 125 | 2d0a7f6b2091 |
| translations/indonesian | `unit-2-indonesian.pdf` | 4.1 Indonesia/Unit 2_Indonesian.pdf | id | 1,841,607 | 1.8 | 81 | d166289d506b |
| translations/indonesian | `unit-3-indonesian.pdf` | 4.1 Indonesia/Unit 3_Indonesian.pdf | id | 3,699,236 | 3.7 | 248 | d24640ea6cd5 |
| translations/indonesian | `unit-4-indonesian.pdf` | 4.1 Indonesia/Unit 4_Indonesian.pdf | id | 3,478,014 | 3.5 | 279 | 28cef2900c34 |
| translations/khmer | `teacher-guide-khmer.pdf` | 4.2 Khmer/Teacher Guide_Khmer.pdf | km | 1,861,217 | 1.9 | 95 | b34c8358ae19 |
| translations/khmer | `unit-1-khmer.pdf` | 4.2 Khmer/Unit 1_Khmer.pdf | km | 7,887,625 | 7.9 | 114 | 141a7f8080f6 |
| translations/khmer | `unit-2-khmer.pdf` | 4.2 Khmer/Unit 2_Khmer.pdf | km | 3,906,006 | 3.9 | 90 | 8fe2c9ae1763 |
| translations/khmer | `unit-3-khmer.pdf` | 4.2 Khmer/Unit 3_Khmer.pdf | km | 6,183,486 | 6.2 | 241 | 7d8f8899f912 |
| translations/khmer | `unit-4-khmer.pdf` | 4.2 Khmer/Unit 4_Khmer.pdf | km | 4,931,590 | 4.9 | 299 | 68afb20357be |
| translations/thai | `teacher-guide-thai.pdf` | 4.3 Thai/Teacher Guide_Thai.pdf | th | 2,959,603 | 3.0 | 75 | 37c7aeee2ad1 |
| translations/thai | `unit-1-thai.pdf` | 4.3 Thai/Unit 1_Thai.pdf | th | 7,517,394 | 7.5 | 137 | b8576b3c2b95 |
| translations/thai | `unit-2-thai.pdf` | 4.3 Thai/Unit 2_Thai.pdf | th | 4,135,302 | 4.1 | 121 | cdb62439dcef |
| translations/thai | `unit-3-thai.pdf` | 4.3 Thai/Unit 3_Thai.pdf | th | 6,720,671 | 6.7 | 284 | 805e6418c817 |
| translations/thai | `unit-4-thai.pdf` | 4.3 Thai/Unit 4_Thai.pdf | th | 3,827,679 | 3.8 | 256 | eda59956d392 |
| translations/vietnamese | `teacher-guide-vietnamese.pdf` | 4.4 Vietnamese/Teacher Guide_Vietnamese.pdf | vi | 2,487,028 | 2.5 | 67 | 242f688830ab |
| translations/vietnamese | `unit-1-vietnamese.pdf` | 4.4 Vietnamese/Unit 1_Vietnamese.pdf | vi | 6,526,262 | 6.5 | 132 | e58fa695fad6 |
| translations/vietnamese | `unit-2-vietnamese.pdf` | 4.4 Vietnamese/Unit 2_Vietnamese.pdf | vi | 6,130,671 | 6.1 | 95 | 2ae585ada892 |
| translations/vietnamese | `unit-3-vietnamese.pdf` | 4.4 Vietnamese/Unit 3_Vietnamese.pdf | vi | 5,801,774 | 5.8 | 303 | cac4a6842d67 |
| translations/vietnamese | `unit-4-vietnamese.pdf` | 4.4 Vietnamese/Unit 4_Vietnamese.pdf | vi | 4,868,550 | 4.9 | 280 | b8b554b700f9 |
| childrens-books | `we-all-eat-rice-en.pdf` | 5. Children Books/5.1 We All Eat Rice EN.pdf | en | 72,583,974 | 72.6 | 18 | 35f36e61d712 |
| childrens-books | `secret-of-spices-en.pdf` | 5. Children Books/5.2 Secret of Spices EN.pdf | en | 64,002,841 | 64.0 | 18 | 5e406bbd890e |

## ผลตรวจความปลอดภัย (28/28 · ไม่แก้ไฟล์)
- เป็น PDF จริง (magic `%PDF-`) ทั้ง 28 · ไม่เข้ารหัส · `pdfinfo -js` ว่างทั้งหมด · `pdfdetach -list` = 0 embedded files ทั้งหมด
- สแกนไบต์ **นอก stream** + ใน ObjStm ที่ inflate ได้ (การสแกนทั้งไฟล์ตรง `/JS` `/AA` ปลอมใน data ของภาพ — ตรวจย้อนดูบริบทแล้วเป็นไบต์สุ่ม ไม่ใช่ dict): ไม่พบ `/JavaScript` `/JS` `/Launch` `/OpenAction` `/AA` `/EmbeddedFile(s)` `/SubmitForm` `/RichMedia` `/GoToR` `/XFA` `/Movie` `/Sound`
- ที่พบ (ไม่อันตราย แต่ควรรู้ → P-497): ลิงก์ `http(s)` ในไฟล์แปล 4 ภาษา (8–424/ไฟล์) · `file:///C:/Users/User/Downloads/https…` ลิงก์เสียใน Unit 1 ของ 4 ภาษา (รวม 7) · `5.2 Secret of Spices` มี `/AcroForm` (ไม่มี JS)
- ข้อจำกัด: เป็นการสแกนโครงสร้าง ไม่ใช่ antivirus · ไม่ได้เปิดดูเนื้อหาทุกหน้า

## ข้อเสนอลดขนาด (ยังไม่แทนไฟล์จริง → P-495/P-496)
ไม่มี ghostscript/qpdf/mutool ในเครื่อง (ไม่ติดตั้งเอง) → ทดลองด้วย macOS Quartz filter "Reduce File Size" ผ่าน Swift PDFKit (ภาพ ≤144ppi + JPEG q0.7) · scratch ถูกลบแล้ว
| ไฟล์ | ก่อน (B) | หลัง (B) | ลด |
|---|---|---|---|
| Unit 3 EN (202 หน้า) | 129,312,661 | 21,684,775 | −83% |
| Unit 2 EN | 54,062,591 | 15,345,890 | −72% |
| Unit 1 EN | 42,838,744 | 28,852,103 | −33% |
| Teacher Guide EN | 14,895,769 | 8,416,535 | −44% |
| Unit 4 EN | 21,000,946 | 17,772,929 | −15% |
| 5.1 We All Eat Rice | 72,583,974 | 71,198,418 | −2% (ภาพเต็มหน้า 150ppi Flate อยู่แล้ว) |
| 5.2 Secret of Spices | 64,002,841 | 63,118,286 | −1% |
- **ตรวจด้วยตา (Unit 3 EN · render 110dpi ก่อน/หลัง):** หน้า 1 (ปก) · หน้า 59 (ภาพอาหารเต็ม) → แยกไม่ออกที่ขนาดจอ · 202 หน้าเท่าเดิม · pdftotext 315,189 → 308,046 ตัวอักษร (หน้า 20 เหมือนกัน) · ภาพปก 417ppi → 101ppi (พิมพ์จะนุ่มลง) · **ไม่ได้ตรวจ** bookmark/tagged/ลิงก์ในไฟล์ที่ลดแล้ว · ตรวจด้วยตาเฉพาะ Unit 3 (ไฟล์อื่นวัดแต่ขนาด)
- หนังสือเด็ก: ต้องเข้ารหัสภาพใหม่เป็น JPEG (ghostscript `DCTEncode`) — ประมาณจาก render 3 หน้า ≈ 12–16MB/เล่ม (ประมาณการ ไม่ใช่ไฟล์จริง)
- Unit 3 EN + Unit 2 EN ลดได้มากด้วยเครื่องมือในเครื่อง · เลขทั้งหมดอยู่ใน P-495/P-496 ให้เจ้าของเลือก · **ไฟล์ใน `out/` ยังเป็นต้นฉบับ**

## ข้อจำกัดที่เจอ
- ไฟล์รวม 495MB (5 ไฟล์ใหญ่ = 73%) ไม่ใช่ WebM → เกณฑ์ 3MB ของ DOD C ใช้ไม่ได้ (ไฟล์ดาวน์โหลดคงตามลูกค้า เหมือนรอบ zone5 11-24) · โหลดไฟล์ 129MB ผ่านมือถือหนัก → P-495
- basename ของ out ไม่ซ้ำกันทั้ง manifest (importer ใช้ `media:<basename>`) · ชื่อภาษา: `indonesian` `khmer` `thai` `vietnamese`
- ไม่ได้ทดสอบเปิด PDF ในเบราว์เซอร์/ตัวอ่านจริงครบ 28 ไฟล์ (pdfinfo อ่านได้ทุกไฟล์ · pdftoppm render หน้าตัวอย่างได้)

---
# media55b — ลด PDF 5 ไฟล์ใหญ่ (2026-11-25 · เจ้าของเลือก P-495 "ลด 5 ไฟล์ใหญ่")
ลด **เฉพาะ** Unit 1–4 EN + Teacher Guide EN ด้วย macOS Quartz filter "Reduce File Size" ผ่าน PDFKit (`scripts/media/pdf_reduce.swift` · ภาพ ≤144ppi · JPEG q0.7) → เขียนทับสำเนาใน `media/out/zone5-55/` · **ต้นฉบับใน `media/src` ไม่แตะ** · หนังสือเด็ก 2 เล่ม + ไฟล์แปล 4 ภาษา (20) + Intro Lesson = ไบต์ต้นฉบับ (sha256 ตรง) · รวม out 495.4MB → **325.3MB**
manifest 5 entry: `bytes` `sha256` `size_mb` `size_label` ใหม่ · `src_bytes` `src_sha256` = ต้นฉบับ · `compressed_from{sha256,bytes,method,filter,decision}`

| ไฟล์ | ก่อน (B / MB) | หลัง (B / MB) | ลด | หน้า | sha256 (12) หลัง |
|---|---|---|---|---|---|
| units/unit-1-people-and-places-en | 42,838,744 / 42.8 | 28,852,103 / 28.9 | −33% | 100 | 10026b24a929 |
| units/unit-2-early-centres-of-power-en | 54,062,591 / 54.1 | 15,345,890 / 15.3 | −72% | 80 | f29d213e2ad7 |
| units/unit-3-rice-and-spice-en | 129,312,661 / 129.3 | 21,684,775 / 21.7 | −83% | 202 | e4d48bb3d88c |
| units/unit-4-envisioning-southeast-asia-en | 21,000,946 / 21.0 | 17,772,929 / 17.8 | −15% | 198 | d2ef7e9a60cd |
| teachers-guide/teacher-guide-en | 14,895,769 / 14.9 | 8,416,535 / 8.4 | −44% | 84 | 87591e82d40c |
| รวม 5 ไฟล์ | 262,110,711 | 92,072,232 | −65% | | |

## วิธีรัน / ทำซ้ำ
`bash scripts/media/encode-1125.sh` (ต้อง macOS swiftc + pdftotext) · script คอมไพล์ `pdf_reduce.swift`/`pdf_stats.swift` ลง tmp แล้วลด + ตรวจ (assert หยุดถ้าไม่ผ่าน ไม่เขียนทับ out)
**Quartz ไม่ byte-deterministic** (สร้างซ้ำ 2 ครั้งต่างกัน ~60 ไบต์ที่ `/ModDate` + `/ID` · ขนาดเท่ากันทุกไบต์) → รันซ้ำ script **ไม่สร้างใหม่** ถ้า out ตรง manifest (`compressed_from.sha256` = sha ต้นฉบับ และ sha256 ของ out ตรง) ⇒ manifest เหมือนเดิมทุกไบต์ (ตรวจ `cmp` แล้ว) · `FORCE=1` สร้างใหม่ (sha จะเปลี่ยน แต่เนื้อหาภาพ/ข้อความเหมือนเดิม)

## ตรวจ (ทุกไฟล์ · ทั้ง 5)
- จำนวนหน้าเท่าเดิม (100/80/202/198/84) · assert ใน script
- outline (bookmark) / link annotation / internal-link: ต้นฉบับ **มี 0 ทั้งหมด** (PDFKit + สแกนไบต์ `/Outlines` `/Annots` `/StructTreeRoot` = 0) → ไม่มีอะไรหายจากข้อนี้
- ข้อความ: `pdftotext` หน้าแรก+หน้าสุดท้าย (normalize ช่องว่าง) เท่าต้นฉบับ (assert) · ทั้งเล่ม: ตัวอักษรไม่นับช่องว่างต่างกัน ≤0.05% และคำที่ต่างเป็นเรื่องการแยก token ของ pdftotext (จุดเดี่ยว `.`/`--`/ลำดับตัวอักษร) ไม่ใช่เนื้อหาหาย
- ตรวจด้วยตา ~110dpi ต้นฉบับ vs ลด (คู่ซ้าย-ขวา) หน้าปก + ปกหลัง ครบทั้ง 5 ไฟล์ · หน้าใน: Unit 1 หน้า 50 (ภาพถ่ายหมู่บ้าน) · Teacher Guide หน้า 42 (ตาราง+ภาพ) → ดูไม่ออกว่าต่าง · PSNR (หน้าที่ดู): ปก 27.5–31.9 dB (ภาพปกใหญ่ JPEG q0.7) · ปกหลัง 32.8–41.3 · หน้าใน 30.7–∞ (Unit 3 หน้า 101 = 51.0 · Unit 4 หน้า 99 = 39.9) · หน้าในของ Unit 2/3/4 ตรวจด้วยตัวเลขเท่านั้น
- ความปลอดภัย: สแกนซ้ำหลังลด (ใน script) ไม่พบ JS/Launch/OpenAction/Embedded

## สิ่งที่หายไป/เปลี่ยน (รายงานตามจริง)
- **`/PageLabels` หาย** (ต้นฉบับมี 1 ชุด: เลขหน้าที่โชว์ใน reader เช่น "48" ของ Lesson 3 → หลังลดจะเป็น 1..N ตามลำดับหน้า) · เลขหน้าที่พิมพ์บนหน้ากระดาษยังอยู่
- XMP metadata ต่อวัตถุ (`/Metadata` 56–154 → 2) หาย · Producer = "macOS Quartz PDFContext" · วันที่แก้ไข = วันที่ลด
- ภาพถูกแบ่งเป็นชิ้นเล็กหลายชิ้น (Teacher Guide: 14 → 449 ภาพ) · ภาพปก 417ppi → ~101ppi (พิมพ์จริงจะนุ่มลง) · ภาพลดเป็น JPEG q0.7 (สูญเสียคุณภาพถาวร ใช้เป็นต้นฉบับพิมพ์ไม่ได้ — ต้นฉบับอยู่ใน `media/src`)
- ไฟล์ที่ลดแล้วไม่ใช่ไบต์เดียวกับ Drive → ถ้าลูกค้าส่งไฟล์ใหม่ ต้องรัน script ใหม่ (FORCE=1)

---
# media1125-dragon — Dragon-shaped incense tray WebM ใหม่ (2026-11-25 · D75)

ต้นฉบับ (เจ้าของอนุญาตดาวน์โหลด · อ่านอย่างเดียว): `Unesco/media/src/2026-11-25/dragon/Dragon-Shaped Mother-of-Pearl Inlaid Incense Tray.webm` → ผล `Unesco/media/out/objects-1125/dragon/` (ไม่ commit) · manifest: เพิ่ม 1 entry `drive-1125/dragon/…` ท้ายไฟล์ (178 entry เดิมไม่เปลี่ยนไบต์ · `git diff` = +46 บรรทัดล้วน)

```bash
bash scripts/media/encode-1125-dragon.sh     # → scripts/media/dragon_1125.py · FORCE=1 ทำใหม่ · รันซ้ำแล้ว manifest `cmp` ตรงกัน
```

| | ก่อน (`drive-1117/Dragon/Dragon-shaped incense tray.webm`) | ใหม่ |
|---|---|---|
| alpha | ❌ ทึบ (alpha_min 255) | **✅ มี** (alpha_min 0 · src = out · tag `alpha_mode=1`) |
| ขนาดภาพ | 1440×810 | 1440×810 |
| fps (container) / เฟรมจริง | 1.667 / 10 เฟรม | 20 / 11 เฟรม (stepped · ~1.82 เฟรม/s) |
| ความยาว | 6.0 s | 6.05 s |
| bytes | 148,717 | 220,071 (copy ไม่ re-encode · ≤3MB · ไม่มีเสียง) |
| out | `objects-1117/dragon/dragon-shaped-incense-tray.webm` | `objects-1125/dragon/dragon-shaped-incense-tray-1125.webm` |
| fallback | poster-only | **`…-1125.hevc.mov` 739,857 B** (HEVC-alpha hvc1 · 1440×810 · 10fps · 6.1s · ffprobe ยืนยัน codec/tag/duration) · poster 26,824 B |

- **การผูก:** entry ใหม่ `object_slug: dragon-shaped-mother-of-pearl-inlaid-incense-tray` + `replaces_key: drive-1117/Dragon/Dragon-shaped incense tray.webm` + `trail_slug: dragon` (ไม่ลบ entry เดิม) — ใช้ `object_slug` เหมือน Buffalo เพราะ **Dragon เป็น trail หลักของวัตถุ** (seed `hero_video_src = Dragon/Dragon-shaped incense tray.webm`) → `sh_import_object_hero_entry()` คืน entry ใหม่เป็น hero ระดับวัตถุ = ของ Dragon ถูกต้อง (ต่างจาก Sulang ที่ trail ใหม่ไม่ใช่ trail หลักจึงต้อง `object_slug: null`)
- **Seashell ไม่ถูกแตะ:** seed `hero_video_by_trail.seashell = Seashell/Dragon-shaped.webm` (ไฟล์แยก · manifest `drive-1117/Seashell/Dragon-shaped.webm` → `objects-1117/seashell/dragon-shaped.webm` คงเดิมไบต์) · ⚠️ wp-dev ตรวจว่าตัว refresh/หน้า detail ของ trail Seashell อ่านจาก per-trail key นี้ ไม่ตกไป hero ระดับวัตถุ (ตัว refresh ที่ใช้ `object_slug` ต้องแทนเฉพาะ trail dragon/ค่าระดับวัตถุ)
- ⚠️ ไฟล์ใหม่เป็น alpha จริง (ของเดิมทึบ) → หน้าที่แสดงต้องใช้ `<source hevc.mov>` ก่อน `<source webm>` + poster (วิธีเดียวกับ Makara/Sulang) · poster ดูด้วยตาแล้ว: มังกรประดับมุก + เส้นร่างมือจุดธูป
- ยังไม่ได้เล่นใน Safari/iOS จริง (ffprobe ไม่แสดง alpha layer ของ HEVC)

---
# trailvideo — วิดีโอใต้แถวรูป Trails ของ Garuda (2026-11-26 · D80)

ต้นฉบับ (เจ้าของอนุญาต · อ่านอย่างเดียว): `Unesco/media/src/2026-11-26/Ada Guna Museum.mp4` → ผล `Unesco/media/out/trails-1126/garuda/` (ไม่ commit) · manifest: เพิ่ม 1 entry `drive-1126/garuda/ada-guna-museum` ท้ายไฟล์ (`git diff` = +48 บรรทัดล้วน · entry เดิมไม่เปลี่ยน)

```bash
bash scripts/media/encode-1126-trailvideo.sh     # → scripts/media/trailvideo_1126.py · FORCE=1 encode ใหม่ (~4.5 นาที) · env VBITRATE=3500k POSTER_SEC=4.5
```
ถ้าไฟล์ out มีอยู่แล้วจะไม่ encode ซ้ำ (manifest เขียนใหม่จาก ffprobe → `cmp` ตรงกัน) · x264 หลายเธรดไม่การันตีไบต์เดิมเมื่อ FORCE

| | ต้นฉบับ | ผล |
|---|---|---|
| ไฟล์ | `Ada Guna Museum.mp4` | `ada-guna-museum-1080p.mp4` |
| video | H.264 Main · 1920×1080 · 60 fps · yuv420p · 15.06 Mbps | H.264 **High** · 1920×1080 · **30 fps** · yuv420p · 3.51 Mbps (libx264 `-preset slow` 2-pass `-b:v 3500k`) |
| audio | AAC-LC stereo 48 kHz 317 kbps | AAC-LC stereo 48 kHz **130 kbps** (`-b:a 128k`) |
| ความยาว | 197.73 s | 197.73 s (video) / 197.74 s (audio) |
| ขนาด | 380,475,020 B (362.9 MiB) | **90,254,411 B (90.3 MB · 86.1 MiB)** · รวม 3.65 Mbps |
| faststart | — | ✅ atom order `ftyp · moov · free · mdat` (moov อยู่หน้า mdat) |
| sha256 (out) | — | `f2c52c8606c168870170ece9f7fec2801a49ddb4b8b4ec6f65a0f6fe60c9edbf` (manifest `sha256`) |

- **poster** `ada-guna-museum-1080p.poster.webp` = เฟรม **วินาทีที่ 4.5** (title card "ADA GUNA MUSEUM · Bali, Indonesia." เต็มบนภาพอรุณรุ่งเหนือหมู่บ้าน) · 1920×1080 · cwebp q80 · **127,092 B** · วินาที 0–1 มืด/ยังไม่มีข้อความ · วินาทีที่ 10 = ป้ายหิน "ADAGUNA MUSEUM" (ตัวเลือกสำรอง)
- **ตรวจตาเทียบต้นฉบับ** (ครอปกลาง 800×450 · วินาที 30 / 100 / 170): ไม่เห็น banding/block · รายละเอียดเนื้อไม้/ขนนก/ขนหมูป่ายังคม · PSNR เฟรมเดี่ยว 38.8 / 38.6 / 37.4 dB
- ไม่ใช่ asset ตกแต่ง → **ยกเว้นเพดาน 3MB** (manifest `within_limit: null` + `limit_exempt`) · ไม่มี alpha → ไม่ต้อง fallback Safari (mp4 H.264 เล่นได้ทุกเบราว์เซอร์) `fallback: null`
- ข้อจำกัด: ฟิลด์ `src` ใน manifest ชี้ `media/src/2026-11-26/…` (ไม่ commit) · bitrate คงที่ ~3.5 Mbps → ฉากเคลื่อนไหวเร็วอาจนุ่มกว่า CRF แต่ขนาดไฟล์แน่นอนตามที่เจ้าของเลือก
