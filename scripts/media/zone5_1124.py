#!/usr/bin/env python3
"""media1124 (2026-11-24 · D67(4)(5) · D68(4)(5)(6)(7)): WebM 2 ไฟล์ + Passport GIF + ไฟล์ดาวน์โหลด Zone 5
-> media/out/{objects-1124,zone5} แล้วเพิ่ม/แทน entry `drive-1124/*` ใน content/media-manifest.json (entry อื่นคงไบต์เดิม · รันซ้ำได้ผลเดิม · ไม่มี timestamp)

usage: zone5_1124.py <src_root> <out_root> <manifest.json>
  src_root = <Unesco>/media/src/2026-11-24   out_root = <Unesco>/media/out
env: LIMIT_BYTES (3000000) MAXW (1440) POSTER_AT (0.35) FALLBACK_FPS (10) GIF_W (620) FORCE (0)

มาตรฐานเดียวกับ encode-1117: WebM src <= 3MB และกว้าง <= 1440 และไม่มีเสียง -> copy (ไม่ re-encode) · poster เฟรม 35% WebP q80 กว้าง <= 640
alpha จริง (decode libvpx-vp9 วัด alpha min < 250) -> .hevc.mov (hevc_videotoolbox) · ทึบ -> fallback = poster
ไฟล์ src เป็นข้อมูลไม่เชื่อถือ: อ่านด้วย ffprobe/ffmpeg/cwebp/webpmux เท่านั้น · ไฟล์ดาวน์โหลด (STL/PDF/PNG) คัดลอกไบต์ต่อไบต์ ไม่เปิด/ไม่รัน"""
import hashlib, json, os, re, shutil, struct, subprocess, sys, tempfile

SRC, OUT, DEST = [os.path.abspath(a) for a in sys.argv[1:4]]
E = os.environ.get
LIMIT = int(E("LIMIT_BYTES", "3000000"))
MAXW = int(E("MAXW", "1440"))
POSTER_AT = float(E("POSTER_AT", "0.35"))
FALLBACK_FPS = int(E("FALLBACK_FPS", "10"))
GIF_W = int(E("GIF_W", "620"))  # ปก Passport แสดงสูง ~384px (Figma ช่อง 551x384) -> 620x874 = ~2.3x ของสูงที่แสดง
FORCE = E("FORCE", "0") == "1"
MEDIA_ROOT = os.path.dirname(OUT)
PREFIX = "drive-1124/"
SOURCE = "drive-2026-11-24"

# (ไฟล์ต้นฉบับ, object_slug ใน content/seed/objects.json (Sulang = None โดยตั้งใจ: ผูก rooster ผ่าน replaces_key ไม่ใช่ object_slug — ดู MEDIA.md), trail_slug, out slug, key ของ entry เดิมที่ถูกแทน)
VIDEOS = [
    ("Sulang.webM.webm", None, "rooster", "sulang-1124", "drive-1117/Chicken&Rooster/Sulang.webm"),
    ("Buffalo(Buffalo-shaped Water Container).webm", "buffalo-shaped-water-container", "buffalo",
     "buffalo-shaped-water-container-1124", "drive-1117/Buffalo/Buffalo-shaped water container.webm"),
]
TRAIL_NAME = {"rooster": "Chicken&Rooster", "buffalo": "Buffalo"}
GIF = ("Passport-fix.gif", "passport-fix")
# (ไฟล์ต้นฉบับ (relative), ชื่อใหม่ (lowercase-hyphen), หมวด, mime, หมายเหตุการใช้)
DOWNLOADS = [
    ("3d/Kalakati.stl", "kalakati.stl", "stl", "model/stl", "5.3 How BIG"),
    ("3d/Phra Upagutta enshrined in a conch shell.stl", "phra-upagutta-enshrined-in-a-conch-shell.stl", "stl", "model/stl", "5.3 How BIG"),
    ("3d/Quail-shaped silver casket.stl", "quail-shaped-silver-casket.stl", "stl", "model/stl", "5.3 How BIG"),
    ("3d/Rooster Tin ingots.stl", "rooster-tin-ingots.stl", "stl", "model/stl", "5.3 How BIG"),
    ("3d/Zoomorphic lime container.stl", "zoomorphic-lime-container.stl", "stl", "model/stl", "5.3 How BIG"),
] + [("postcards/Learning Card %s.pdf" % c, "learning-card-%s.pdf" % c.lower(), "pdf", "application/pdf", "5.5 Shared Histories")
     for c in "ABCDEFG"] + [
    ("(A5)draw your artefact.png", "a5-draw-your-artefact.png", "png-template", "image/png", "5.2 Card-and-Art Game (template ประกอบ A4 ฝั่ง browser)"),
]


def run(cmd, **kw):
    return subprocess.run(cmd, check=True, capture_output=True, text=True, stdin=subprocess.DEVNULL, **kw).stdout


def fsize(p):
    return os.path.getsize(p)


def file_sha(path):
    h = hashlib.sha256()
    with open(path, "rb") as f:
        for b in iter(lambda: f.read(1 << 20), b""):
            h.update(b)
    return h.hexdigest()


def rel(path):
    return "media/" + os.path.relpath(path, MEDIA_ROOT)


def probe(path, vcodec=None, count=True):
    cmd = ["ffprobe", "-v", "error"] + (["-c:v", vcodec] if vcodec else [])
    cmd += ["-select_streams", "v:0", "-show_entries",
            "stream=codec_name,pix_fmt,width,height,avg_frame_rate:stream_tags=alpha_mode:format=duration", "-of", "json", path]
    j = json.loads(run(cmd))
    st = j["streams"][0]
    n, d = st["avg_frame_rate"].split("/")
    fr = None
    if count:
        c = ["ffprobe", "-v", "error"] + (["-c:v", vcodec] if vcodec else []) + [
            "-count_frames", "-select_streams", "v:0", "-show_entries", "stream=nb_read_frames", "-of", "json", path]
        fr = int(json.loads(run(c))["streams"][0]["nb_read_frames"])
    return {"frames": fr, "codec": st["codec_name"], "pix_fmt": st["pix_fmt"], "width": st["width"], "height": st["height"],
            "fps": round(int(n) / int(d), 3), "duration_s": round(float(j["format"].get("duration", 0)), 3),
            "alpha_tag": st.get("tags", {}).get("alpha_mode") == "1"}


def has_audio(path):
    return bool(run(["ffprobe", "-v", "error", "-select_streams", "a", "-show_entries", "stream=codec_type", "-of", "csv=p=0", path]).strip())


def alpha_min(path):
    r = subprocess.run(["ffmpeg", "-nostdin", "-v", "error", "-c:v", "libvpx-vp9", "-i", path, "-vf",
                        "fps=2,format=yuva420p,alphaextract,signalstats,metadata=print:key=lavfi.signalstats.YMIN:file=-",
                        "-f", "null", "-"], capture_output=True, text=True)
    vals = [int(x) for x in re.findall(r"YMIN=(\d+)", r.stdout + r.stderr)]
    return min(vals) if vals else 255


def content_md5(path):
    return run(["ffmpeg", "-nostdin", "-v", "error", "-c:v", "libvpx-vp9", "-i", path, "-map", "0:v:0", "-f", "md5", "-"]).strip().replace("MD5=", "")


def process_video(fname, object_slug, trail_slug, slug, replaces):
    src = os.path.join(SRC, fname)
    od = os.path.join(OUT, "objects-1124", trail_slug)
    os.makedirs(od, exist_ok=True)
    o, p, m = (os.path.join(od, slug + x) for x in (".webm", ".poster.webp", ".hevc.mov"))
    tmp = tempfile.mkdtemp(prefix="m1124-")
    try:
        ps = probe(src, "libvpx-vp9")
        audio = has_audio(src)
        a_src = alpha_min(src)
        real = a_src < 250
        sz = fsize(src)
        if not (sz <= LIMIT and ps["width"] <= MAXW and not audio):
            raise SystemExit("ต้อง re-encode (เกิน limit/กว้าง/มีเสียง) — ไม่ได้ทำใน script นี้ (ไม่เกิดกับ 2 ไฟล์นี้): " + src)
        if FORCE or not os.path.exists(o) or os.path.getmtime(src) > os.path.getmtime(o):
            shutil.copyfile(src, o)
        po = probe(o, "libvpx-vp9")
        a_out = alpha_min(o)
        assert (a_out < 250) == real, ("alpha src/out ไม่ตรงกัน", src, a_src, a_out)
        t = round(po["duration_s"] * POSTER_AT, 3)
        png = os.path.join(tmp, "poster.png")
        run(["ffmpeg", "-nostdin", "-v", "error", "-y", "-c:v", "libvpx-vp9", "-ss", str(t), "-i", o, "-frames:v", "1",
             "-vf", "scale='min(640,iw)':-2:flags=lanczos,format=rgba", png])
        run(["cwebp", "-quiet", "-q", "80", "-alpha_q", "90", png, "-o", p])
        if real:
            if FORCE or not os.path.exists(m) or os.path.getmtime(o) > os.path.getmtime(m):
                if os.path.exists(m):
                    os.remove(m)
                run(["ffmpeg", "-nostdin", "-v", "error", "-y", "-c:v", "libvpx-vp9", "-i", o, "-vf",
                     "fps=%d,format=bgra" % FALLBACK_FPS, "-an", "-c:v", "hevc_videotoolbox", "-alpha_quality", "0.75",
                     "-allow_sw", "1", "-b:v", "1500k", "-tag:v", "hvc1", "-movflags", "+faststart", m])
            pm = probe(m)
            assert pm["codec"] == "hevc", pm
            assert abs(pm["duration_s"] - po["duration_s"]) < 0.25, ("fallback duration ผิด", pm, po)
            fb = {"type": "hevc-alpha-mov", "file": rel(m), "bytes": fsize(m), "codec": pm["codec"],
                  "pix_fmt": pm["pix_fmt"], "duration_s": pm["duration_s"]}
        else:
            if os.path.exists(m):
                os.remove(m)
            fb = {"type": "poster-only", "file": rel(p),
                  "note": "ทึบ ไม่มี transparency: เบราว์เซอร์ที่เล่น VP9 WebM ได้ใช้ตัว WebM ตรงๆ ; ที่เล่นไม่ได้แสดง poster"}
        key = PREFIX + fname
        return {
            "id": key, "key": key, "key_normalized": key, "trail": TRAIL_NAME[trail_slug], "trail_slug": trail_slug, "object_slug": object_slug,
            "source": SOURCE, "kind": "video", "usage": "object-hero", "replaces_key": replaces,
            "src": "media/src/2026-11-24/" + fname, "out": rel(o), "poster": rel(p), "fallback": fb,
            "bytes": fsize(o), "src_bytes": sz, "poster_bytes": fsize(p),
            "duration_s": po["duration_s"], "width": po["width"], "height": po["height"], "fps": po["fps"],
            "frames": po["frames"], "effective_fps": round(po["frames"] / po["duration_s"], 3),
            "has_alpha": real, "alpha_tag": ps["alpha_tag"], "alpha_min_src": a_src, "alpha_min_out": a_out,
            "src_width": ps["width"], "src_height": ps["height"], "src_fps": ps["fps"], "src_has_audio": audio,
            "src_duration_s": ps["duration_s"], "encode": "copy", "src_content_md5": content_md5(src), "src_sha256": file_sha(src),
            "within_limit": fsize(o) <= LIMIT, "dup_of": None,
        }
    finally:
        shutil.rmtree(tmp, ignore_errors=True)


def gif_info(path):
    """ดีเลย์ต่อเฟรม (หน่วย 1/100 s) · loop (0 = วนไม่จบ) · เฟรมที่ใช้ transparency จาก GCE ของไฟล์ GIF"""
    d = open(path, "rb").read()
    delays, pos = [], 0
    while True:
        j = d.find(b"\x21\xf9\x04", pos)
        if j < 0:
            break
        delays.append(struct.unpack("<H", d[j + 4:j + 6])[0])
        pos = j + 8
    k = d.find(b"NETSCAPE2.0")
    loop = struct.unpack("<H", d[k + 14:k + 16])[0] if k >= 0 else None
    return {"delays_cs": delays, "loop": loop}


def webp_info(path):
    t = run(["webpmux", "-info", path])
    m = re.search(r"Canvas size: (\d+) x (\d+)", t)
    lp = re.search(r"Loop Count\s*:\s*(\d+)", t)
    durs = [int(x) for x in re.findall(r"^\s*\d+:\s+\d+\s+\d+\s+\w+\s+\d+\s+\d+\s+(\d+)\s", t, re.M)]
    return {"width": int(m.group(1)), "height": int(m.group(2)), "loop": int(lp.group(1)) if lp else None, "frame_ms": durs}


def frame_psnr(a, b, w, h, tmp):
    """PSNR ต่อเฟรม (a เทียบ b · ทั้งคู่ถูก scale เป็น wxh · ไม่ทำ fps conversion) -> list"""
    r = subprocess.run(["ffmpeg", "-nostdin", "-v", "error", "-i", a, "-i", b, "-filter_complex",
                        "[0:v]scale=%d:%d:flags=lanczos,format=rgb24[x];[1:v]scale=%d:%d:flags=lanczos,format=rgb24[y];[x][y]psnr=stats_file=-" % (w, h, w, h),
                        "-fps_mode", "passthrough", "-f", "null", "-"], capture_output=True, text=True)
    return [float(x) for x in re.findall(r"psnr_avg:([\d.]+|inf)", r.stdout + r.stderr)]


def process_gif(fname, slug):
    src = os.path.join(SRC, fname)
    od = os.path.join(OUT, "zone5")
    os.makedirs(od, exist_ok=True)
    g, w, p = (os.path.join(od, slug + x) for x in (".gif", ".webp", ".poster.webp"))
    tmp = tempfile.mkdtemp(prefix="g1124-")
    try:
        gi = probe(src, count=True)
        gsrc = gif_info(src)
        if FORCE or not os.path.exists(g) or os.path.getmtime(src) > os.path.getmtime(g):
            # ย่อด้วย lanczos · palette เดียวทั้งไฟล์ (stats_mode=full · diff ทำให้สีพื้นเฟรมสุดท้ายเพี้ยน PSNR 28 dB) · ไม่เปลี่ยนจำนวน/ลำดับเฟรม · ดีเลย์เฟรมละ 33cs เท่าเดิม (ตรวจด้านล่าง) · loop 0
            run(["ffmpeg", "-nostdin", "-v", "error", "-y", "-i", src, "-vf",
                 "scale=%d:-2:flags=lanczos,split[a][b];[a]palettegen=stats_mode=full[p];"
                 "[b][p]paletteuse=dither=sierra2_4a" % GIF_W, "-loop", "0", g])
        if FORCE or not os.path.exists(w) or os.path.getmtime(g) > os.path.getmtime(w):
            run(["gif2webp", "-mixed", "-q", "80", "-m", "6", g, "-o", w])
        go = probe(g, count=True)
        gdst = gif_info(g)
        wi = webp_info(w)
        assert go["frames"] == gi["frames"], ("จำนวนเฟรมเปลี่ยน", go["frames"], gi["frames"])
        assert gdst["delays_cs"] == gsrc["delays_cs"], ("จังหวะเฟรมเปลี่ยน", gdst, gsrc)
        assert gdst["loop"] == gsrc["loop"], ("loop เปลี่ยน", gdst, gsrc)
        assert [x * 10 for x in gsrc["delays_cs"]] == wi["frame_ms"] and wi["loop"] == 0, ("WebP ดีเลย์/loop ไม่ตรง", wi)
        ps = frame_psnr(g, src, gi["width"] // 2, gi["height"] // 2, tmp)  # เทียบที่ครึ่งขนาด (ต้นฉบับย่อ lanczos เท่ากัน)
        assert len(ps) == gi["frames"], ("PSNR จำนวนเฟรม", len(ps))
        assert min(ps) >= 40, ("คุณภาพ GIF ย่อต่ำเกิน", ps)
        # poster = เฟรมแรก (WebP กว้าง <= 640)
        png = os.path.join(tmp, "f0.png")
        run(["ffmpeg", "-nostdin", "-v", "error", "-y", "-i", g, "-frames:v", "1", "-vf", "scale='min(640,iw)':-2:flags=lanczos,format=rgba", png])
        run(["cwebp", "-quiet", "-q", "80", "-alpha_q", "90", png, "-o", p])
        a_src = alpha_min_gif(src)
        assert a_src >= 250, "GIF ต้นฉบับมีพิกเซลโปร่งใส — script นี้ไม่รักษา alpha ของ GIF"
        key = PREFIX + fname
        return {"id": key, "key": key, "key_normalized": key, "object_slug": None, "source": SOURCE, "usage": "zone5-passport-cover",
                "kind": "animation", "format": "gif", "src": "media/src/2026-11-24/" + fname, "src_bytes": fsize(src), "src_sha256": file_sha(src),
                "src_width": gi["width"], "src_height": gi["height"], "src_frames": gi["frames"], "src_duration_s": gi["duration_s"],
                "src_frame_cs": gsrc["delays_cs"], "src_loop": gsrc["loop"], "src_has_alpha_pixels": a_src < 250,
                "out": rel(g), "still": None, "poster": rel(p),
                "fallback": {"type": "poster-only", "file": rel(p), "note": "GIF เล่นได้ทุกเบราว์เซอร์ ; poster = เฟรมแรก (ใช้ตอน prefers-reduced-motion ได้)"},
                "alt": {"format": "webp-animated", "file": rel(w), "bytes": fsize(w), "width": wi["width"], "height": wi["height"],
                        "frame_ms": wi["frame_ms"], "loop": wi["loop"],
                        "note": "เล็กกว่า GIF ~3.6x · Safari 14+/iOS 14+ · ใช้ <picture> หรือ <img> ตรงๆ ถ้าไม่ต้องรองรับต่ำกว่านั้น"},
                "bytes": fsize(g), "poster_bytes": fsize(p), "width": go["width"], "height": go["height"], "frames": go["frames"],
                "duration_s": go["duration_s"], "frame_cs": gdst["delays_cs"], "loop": gdst["loop"], "has_alpha": False,
                "resize": {"from": [gi["width"], gi["height"]], "to": [go["width"], go["height"]], "filter": "lanczos",
                           "note": "แสดงจริงสูง ~384px (Figma 551x384) -> 874px = ~2.3x · ไม่เปลี่ยนลำดับ/จังหวะเฟรม (ตรวจ assert)"},
                "psnr_vs_src_half_db": {"min": min(ps), "mean": round(sum(ps) / len(ps), 2)},
                "within_limit": fsize(g) <= LIMIT}
    finally:
        shutil.rmtree(tmp, ignore_errors=True)


def alpha_min_gif(path):
    r = subprocess.run(["ffmpeg", "-nostdin", "-v", "error", "-i", path, "-vf",
                        "format=rgba,alphaextract,signalstats,metadata=print:key=lavfi.signalstats.YMIN:file=-", "-f", "null", "-"],
                       capture_output=True, text=True)
    vals = [int(x) for x in re.findall(r"YMIN=(\d+)", r.stdout + r.stderr)]
    return min(vals) if vals else 255


def sniff(path, cat):
    """ตรวจหัวไฟล์ (อ่านไบต์เท่านั้น) -> บอกรูปแบบจริง"""
    with open(path, "rb") as f:
        h = f.read(1024)
    if cat == "pdf":
        assert h.startswith(b"%PDF-"), path
        return h[:8].decode("ascii", "ignore").strip()
    if cat == "png-template":
        assert h.startswith(b"\x89PNG\r\n\x1a\n"), path
        w, hh = struct.unpack(">II", h[16:24])
        return "PNG %dx%d" % (w, hh)
    if cat == "stl":
        if h[:5].lower() == b"solid" and b"facet" in h:
            return "ascii"
        n = struct.unpack("<I", h[80:84])[0]
        assert 84 + 50 * n == fsize(path), ("STL binary ขนาดไม่ตรงจำนวน triangle", path, n)
        return "binary %d triangles" % n
    return "?"


def process_download(srcrel, newname, cat, mime, usage):
    src = os.path.join(SRC, srcrel)
    od = os.path.join(OUT, "zone5")
    os.makedirs(od, exist_ok=True)
    dst = os.path.join(od, newname)
    if FORCE or not os.path.exists(dst) or os.path.getmtime(src) > os.path.getmtime(dst):
        shutil.copyfile(src, dst)
    sha = file_sha(dst)
    assert sha == file_sha(src), ("copy ไม่ตรงต้นฉบับ", src)
    key = PREFIX + srcrel
    return {"id": key, "key": key, "key_normalized": key, "object_slug": None, "source": SOURCE, "kind": "download",
            "usage": "zone5-download", "category": cat, "mime": mime, "used_in": usage,
            "src": "media/src/2026-11-24/" + srcrel, "src_name": os.path.basename(srcrel), "out": rel(dst), "out_name": newname,
            "bytes": fsize(dst), "src_bytes": fsize(src), "sha256": sha, "format_detail": sniff(dst, cat), "has_alpha": False,
            "within_limit": True}


def main():
    entries = [process_video(*v) for v in VIDEOS]
    entries.append(process_gif(*GIF))
    entries += [process_download(*d) for d in DOWNLOADS]
    names = [e["out_name"] for e in entries if e.get("out_name")]
    assert len(set(names)) == len(names)
    doc = json.load(open(DEST))
    keep = [e for e in doc["files"] if not str(e.get("id", "")).startswith(PREFIX)]
    # object_slug ของ entry ใหม่ต้องไม่ชนกับ entry อื่น (importer เลือก entry แรกที่ object_slug ตรง)
    for e in entries:
        if e.get("object_slug"):
            assert not any(k.get("object_slug") == e["object_slug"] for k in keep), ("object_slug ซ้ำ", e["object_slug"])
    doc["files"] = keep + entries
    with open(DEST, "w") as fh:
        json.dump(doc, fh, indent=2, ensure_ascii=False)
        fh.write("\n")
    print("manifest: %s (+%d drive-1124 entries, existing %d)" % (DEST, len(entries), len(keep)))


if __name__ == "__main__":
    main()
