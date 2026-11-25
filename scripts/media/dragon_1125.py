#!/usr/bin/env python3
"""media1125 (2026-11-25 · D75): WebM ใหม่ของ Dragon-shaped incense tray (trail Dragon)
-> media/out/objects-1125/dragon แล้วเพิ่ม/แทน entry `drive-1125/*` ใน content/media-manifest.json (entry อื่นคงไบต์เดิม · รันซ้ำได้ผลเดิม · ไม่มี timestamp)

usage: dragon_1125.py <src_root> <out_root> <manifest.json>
  src_root = <Unesco>/media/src/2026-11-25   out_root = <Unesco>/media/out
env: LIMIT_BYTES (3000000) MAXW (1440) POSTER_AT (0.35) FALLBACK_FPS (10) FORCE (0)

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
FORCE = E("FORCE", "0") == "1"
MEDIA_ROOT = os.path.dirname(OUT)
PREFIX = "drive-1125/"  # key = PREFIX + <trail>/<file>
OWN = PREFIX + "dragon/"  # entry ของ script นี้เท่านั้น (drive-1125/sh55/* เป็นของ sh55_1125.py ห้ามลบ)
SOURCE = "drive-2026-11-25"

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
    od = os.path.join(OUT, "objects-1125", trail_slug)
    os.makedirs(od, exist_ok=True)
    o, p, m = (os.path.join(od, slug + x) for x in (".webm", ".poster.webp", ".hevc.mov"))
    tmp = tempfile.mkdtemp(prefix="m1125-")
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
            "id": key, "key": key, "key_normalized": key, "trail": "Dragon", "trail_slug": trail_slug, "object_slug": object_slug,
            "source": SOURCE, "kind": "video", "usage": "object-hero", "replaces_key": replaces,
            "src": "media/src/2026-11-25/" + fname, "out": rel(o), "poster": rel(p), "fallback": fb,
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



# (ไฟล์ต้นฉบับ, object_slug, trail_slug, out slug, key ของ entry เดิมที่ถูกแทน)
# object_slug = วัตถุนี้ trail หลัก = Dragon (seed hero_video_src = Dragon/…) · Seashell มีไฟล์แยก (drive-1117/Seashell/Dragon-shaped.webm) ผ่าน hero_video_by_trail -> ไม่ถูกแตะ
VIDEOS = [
    ("dragon/Dragon-Shaped Mother-of-Pearl Inlaid Incense Tray.webm", "dragon-shaped-mother-of-pearl-inlaid-incense-tray", "dragon",
     "dragon-shaped-incense-tray-1125", "drive-1117/Dragon/Dragon-shaped incense tray.webm"),
]


def main():
    entries = [process_video(*v) for v in VIDEOS]
    doc = json.load(open(DEST))
    keep = [e for e in doc["files"] if not str(e.get("id", "")).startswith(OWN)]
    for e in entries:
        if e.get("object_slug"):
            assert not any(k.get("object_slug") == e["object_slug"] for k in keep), ("object_slug ซ้ำ", e["object_slug"])
        assert any(k.get("key") == e["replaces_key"] for k in keep), ("replaces_key ไม่พบ", e["replaces_key"])
    doc["files"] = keep + entries
    with open(DEST, "w") as fh:
        json.dump(doc, fh, indent=2, ensure_ascii=False)
        fh.write("\n")
    print("manifest: %s (+%d drive-1125 entries, existing %d)" % (DEST, len(entries), len(keep)))


if __name__ == "__main__":
    main()
