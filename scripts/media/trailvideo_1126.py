#!/usr/bin/env python3
"""trailvideo (D80): เพิ่ม/แทน entry `drive-1126/garuda/ada-guna-museum` ใน content/media-manifest.json จาก ffprobe จริง (entry อื่นคงเดิม · รันซ้ำได้ผลเดิม · ไม่มี timestamp)
usage: trailvideo_1126.py <src.mp4> <out.mp4> <poster.webp> <manifest.json> <vbitrate> <poster_sec>"""
import hashlib, json, os, subprocess, sys

SRC, OUT, POSTER, DEST, VBR, PSEC = sys.argv[1:7]
ID = "drive-1126/garuda/ada-guna-museum"
UNESCO = os.path.abspath(os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "..", "..", ".."))


def probe(p):
    j = json.loads(subprocess.run(["ffprobe", "-v", "error", "-show_streams", "-show_format", "-of", "json", p],
                                  check=True, capture_output=True, text=True).stdout)
    v = next(s for s in j["streams"] if s["codec_type"] == "video")
    a = next((s for s in j["streams"] if s["codec_type"] == "audio"), None)
    n, d = v["avg_frame_rate"].split("/")
    return {"vcodec": v["codec_name"], "profile": v.get("profile"), "pix_fmt": v["pix_fmt"], "width": v["width"], "height": v["height"],
            "fps": round(int(n) / int(d), 3), "duration_s": round(float(j["format"]["duration"]), 2),
            "bit_rate": int(j["format"]["bit_rate"]), "acodec": a and a["codec_name"], "achannels": a and a["channels"],
            "abit_rate": a and int(a["bit_rate"]), "bytes": int(j["format"]["size"])}


def sha(p):
    h = hashlib.sha256()
    with open(p, "rb") as f:
        for c in iter(lambda: f.read(1 << 20), b""):
            h.update(c)
    return h.hexdigest()


def rel(p):
    # path เทียบกับ Unesco root (เหมือน entry อื่น: media/...) · src อยู่ใต้ media/src
    ap = os.path.abspath(p)
    marker = os.sep + "media" + os.sep
    return ap[ap.index(marker) + 1:] if marker in ap else ap


s, o = probe(SRC), probe(OUT)
assert o["width"] == 1920 and o["height"] == 1080 and o["vcodec"] == "h264" and o["pix_fmt"] == "yuv420p" and o["fps"] == 30.0
entry = {
    "id": ID, "key": ID, "key_normalized": ID,
    "trail": "Garuda", "trail_slug": "garuda", "object_slug": None,
    "source": "drive-2026-11-26", "kind": "video", "usage": "trail-video",
    "src": rel(SRC), "out": rel(OUT), "poster": rel(POSTER),
    "poster_sec": float(PSEC), "poster_bytes": os.path.getsize(POSTER),
    "fallback": None,
    "bytes": o["bytes"], "src_bytes": s["bytes"], "sha256": sha(OUT),
    "duration_s": o["duration_s"], "width": o["width"], "height": o["height"], "fps": o["fps"],
    "has_alpha": False, "has_audio": True,
    "codec": "h264-" + str(o["profile"]).lower() + "+aac", "pix_fmt": o["pix_fmt"],
    "audio": {"codec": o["acodec"], "channels": o["achannels"], "bit_rate": o["abit_rate"]},
    "bit_rate": o["bit_rate"], "target_vbitrate": VBR, "faststart": True, "mime": "video/mp4",
    "src_width": s["width"], "src_height": s["height"], "src_fps": s["fps"], "src_duration_s": s["duration_s"],
    "src_codec": s["vcodec"], "src_bit_rate": s["bit_rate"], "src_sha256": sha(SRC),
    "encode": "libx264 slow 2-pass " + VBR + " fps=30 high yuv420p + aac 128k faststart",
    "within_limit": None, "limit_exempt": "D80 trail-video (เจ้าของเลือก ~90MB · ไม่ใช่ asset ตกแต่ง ≤3MB)",
    "dup_of": None,
}
doc = json.load(open(DEST))
doc["files"] = [e for e in doc["files"] if e.get("id") != ID] + [entry]
with open(DEST, "w") as fh:
    json.dump(doc, fh, indent=2, ensure_ascii=False)
    fh.write("\n")
print("manifest: %s entry %s bytes=%d (%.1f MB) br=%d" % (DEST, ID, o["bytes"], o["bytes"] / 1e6, o["bit_rate"]))
