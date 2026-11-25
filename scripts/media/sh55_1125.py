#!/usr/bin/env python3
"""media55 (2026-11-25 · D74): PDF 28 ไฟล์ของหน้า 5.5 Teaching Package -> media/out/zone5-55/<กลุ่ม>/<ชื่อ>.pdf
แล้วเพิ่ม/แทน entry `drive-1125/sh55/*` ใน content/media-manifest.json (entry อื่นคงไบต์เดิม · รันซ้ำได้ผลเดิม · ไม่มี timestamp)

usage: sh55_1125.py <src_root=.../media/src/2026-11-25/shared-histories> <out_root=.../media/out> <manifest.json>
ไฟล์ PDF เป็นข้อมูลไม่เชื่อถือ: อ่านด้วย pdfinfo/pdfdetach/pdftotext + สแกนไบต์ (ไม่เปิด/ไม่รัน · ไม่แก้ต้นฉบับใน media/src)
media55b (เจ้าของตัดสิน P-495 = "ลด 5 ไฟล์ใหญ่"): COMPRESS (Unit 1-4 EN + Teacher Guide EN) -> ลดด้วย macOS Quartz filter "Reduce File Size" ผ่าน PDFKit
  (scripts/media/pdf_reduce.swift: ภาพ <=144ppi JPEG q0.7) · ที่เหลือคัดลอกไบต์ต่อไบต์ (sha256 = ต้นฉบับ)
  ผล Quartz ไม่ byte-deterministic (ต่างกันที่ /ModDate + /ID ~60 ไบต์) -> รันซ้ำ: ถ้า out เดิมตรงกับ manifest (compressed_from.sha256 = sha ต้นฉบับ + sha256 out ตรง) จะ **ไม่สร้างใหม่** (FORCE=1 สร้างใหม่) ทำให้ manifest เหมือนเดิม
  ตรวจทุกครั้งที่สร้าง: จำนวนหน้า · outline/link (pdf_stats.swift) · pdftotext หน้าแรก/หน้าสุดท้าย (เทียบ normalize whitespace) = ต้นฉบับ"""
import hashlib, json, os, re, shutil, subprocess, sys, tempfile, zlib

SRC, OUT, DEST = [os.path.abspath(a) for a in sys.argv[1:4]]
FORCE = os.environ.get("FORCE", "0") == "1"
MEDIA_ROOT = os.path.dirname(OUT)
PREFIX = "drive-1125/sh55/"
SOURCE = "drive-2026-11-25"
ZONE = "zone5-55"
LANG = {"en": "English", "id": "Indonesian", "km": "Khmer", "th": "Thai", "vi": "Vietnamese"}
UNIT_TITLES = {1: "People and Places", 2: "Early Centres of Power", 3: "Rice and Spice", 4: "Envisioning Southeast Asia"}

# (path ต้นฉบับ (relative ใต้ SRC), กลุ่ม out, ชื่อใหม่ (ไม่รวม .pdf), lang, role, unit, title)
ITEMS = [
    ("1. ABOUT and 3. UNITS/Unit %d_%s EN.pdf" % (n, t), "units", "unit-%d-%s-en" % (n, t.lower().replace(" ", "-")), "en", "unit", n, "Unit %d: %s" % (n, t))
    for n, t in UNIT_TITLES.items()
] + [
    ("2. TEACHER_S GUIDE/Intro Lesson EN.pdf", "teachers-guide", "intro-lesson-en", "en", "intro-lesson", None, "Intro Lesson"),
    ("2. TEACHER_S GUIDE/Teacher Guide EN.pdf", "teachers-guide", "teacher-guide-en", "en", "teacher-guide", None, "Teacher Guide"),
]
for folder, name, code in [("4.1 Indonesia", "Indonesian", "id"), ("4.2 Khmer", "Khmer", "km"), ("4.3 Thai", "Thai", "th"), ("4.4 Vietnamese", "Vietnamese", "vi")]:
    slug = name.lower()
    ITEMS.append(("%s/Teacher Guide_%s.pdf" % (folder, name), "translations/" + slug, "teacher-guide-" + slug, code, "teacher-guide", None, "Teacher Guide (%s)" % name))
    for n, t in UNIT_TITLES.items():
        ITEMS.append(("%s/Unit %d_%s.pdf" % (folder, n, name), "translations/" + slug, "unit-%d-%s" % (n, slug), code, "unit", n, "Unit %d: %s (%s)" % (n, t, name)))
ITEMS += [
    ("5. Children Books/5.1 We All Eat Rice EN.pdf", "childrens-books", "we-all-eat-rice-en", "en", "childrens-book", None, "We All Eat Rice"),
    ("5. Children Books/5.2 Secret of Spices EN.pdf", "childrens-books", "secret-of-spices-en", "en", "childrens-book", None, "Secret of Spices"),
]

COMPRESS = {"1. ABOUT and 3. UNITS/Unit %d_%s EN.pdf" % (n, t) for n, t in UNIT_TITLES.items()} | {"2. TEACHER_S GUIDE/Teacher Guide EN.pdf"}
QFILTER = "/System/Library/Filters/Reduce File Size.qfilter"
HERE = os.path.dirname(os.path.abspath(__file__))
KEYS = [b"/JavaScript", b"/JS", b"/EmbeddedFile", b"/EmbeddedFiles", b"/Launch", b"/OpenAction", b"/AA", b"/SubmitForm", b"/RichMedia",
        b"/GoToR", b"/ImportData", b"/XFA", b"/AcroForm", b"/Encrypt", b"/Movie", b"/Sound", b"/URI"]


def run(cmd):
    return subprocess.run(cmd, check=True, capture_output=True, text=True, stdin=subprocess.DEVNULL).stdout


def file_sha(path):
    h = hashlib.sha256()
    with open(path, "rb") as f:
        for b in iter(lambda: f.read(1 << 20), b""):
            h.update(b)
    return h.hexdigest()


def rel(path):
    return "media/" + os.path.relpath(path, MEDIA_ROOT)


def _count(buf, res, hosts):
    for k in KEYS:
        n = len(re.findall(re.escape(k) + rb"(?![A-Za-z0-9])", buf))
        if n:
            res[k.decode()] = res.get(k.decode(), 0) + n
    for m in re.finditer(rb"/URI\s*\(([^)]{0,300})\)", buf):
        u = m.group(1).decode("latin1")
        mm = re.match(r"([a-zA-Z][a-zA-Z0-9+.-]*:)(//)?([^/?#]*)", u)
        hosts.append(mm.group(1) if mm and mm.group(1) == "file:" else (mm.group(3).lower() if mm else "?"))


def scan(path):
    """นับ key เสี่ยง นอก stream (ข้อมูลไบนารีของ stream ทำให้ /JS /AA ตรงมั่ว) + ใน ObjStm ที่ inflate ได้ · ไม่แก้/ไม่รันอะไร"""
    d = open(path, "rb").read()
    assert d[:5] == b"%PDF-", ("ไม่ใช่ PDF", path)
    res, hosts, pos, out = {}, [], 0, []
    for m in re.finditer(rb"(?<!end)stream\r?\n", d):
        if m.start() < pos:
            continue
        e = d.find(b"endstream", m.end())
        if e < 0:
            break
        out.append(d[pos:m.end()])
        hdr = d[max(0, m.start() - 600):m.start()]
        if b"/ObjStm" in hdr[hdr.rfind(b"obj"):]:
            try:
                _count(zlib.decompress(d[m.end():e]), res, hosts)
            except zlib.error:
                pass
        pos = e
    out.append(d[pos:])
    _count(b"".join(out), res, hosts)
    return res, hosts


def pdf_facts(path):
    t = run(["pdfinfo", path])
    g = lambda k: (re.search(r"^%s:\s*(.*)$" % k, t, re.M) or [None, ""])[1].strip()
    js = run(["pdfinfo", "-js", path]).strip()
    emb = run(["pdfdetach", "-list", path]).strip().splitlines()[0]
    return {"pages": int(g("Pages")), "pdf_version": g("PDF version"), "page_size": g("Page size"), "producer": g("Producer"),
            "encrypted": g("Encrypted") == "yes", "form": g("Form"), "pdfinfo_js": js != "", "embedded_files": emb != "0 embedded files"}


def norm_text(path, page):
    t = run(["pdftotext", "-f", str(page), "-l", str(page), path, "-"])
    return re.sub(r"\s+", " ", t).strip()


def swift_tool(name, tmp):
    exe = os.path.join(tmp, name)
    if not os.path.exists(exe):
        run(["swiftc", "-O", os.path.join(HERE, name + ".swift"), "-o", exe])
    return exe


def stats(path, tmp):
    return json.loads(run([swift_tool("pdf_stats", tmp), path]))


def compress(src, dst):
    """ลดด้วย Quartz แล้วตรวจ: หน้า · outline/link · ข้อความหน้าแรก/สุดท้าย (ไม่ผ่าน = assert ล้ม ไม่เขียนทับ out)"""
    tmp = tempfile.mkdtemp(prefix="m55b-")
    try:
        part = os.path.join(tmp, "out.pdf")
        run([swift_tool("pdf_reduce", tmp), src, part, QFILTER])
        a, b = stats(src, tmp), stats(part, tmp)
        assert a == b, ("หน้า/outline/link เปลี่ยนหลังลด", src, a, b)
        n = a["pages"]
        for pg in (1, n):
            assert norm_text(src, pg) == norm_text(part, pg), ("ข้อความหน้า %d ไม่ตรงต้นฉบับ" % pg, src)
        assert os.path.getsize(part) < os.path.getsize(src), ("ไม่เล็กลง", src)
        shutil.copyfile(part, dst)
        return a
    finally:
        shutil.rmtree(tmp, ignore_errors=True)


def main():
    on_disk = sorted(os.path.relpath(os.path.join(r, f), SRC) for r, _, fs in os.walk(SRC) for f in fs if f.lower().endswith(".pdf"))
    assert on_disk == sorted(i[0] for i in ITEMS), ("รายการ PDF ใน src ไม่ตรงกับ ITEMS", set(on_disk) ^ set(i[0] for i in ITEMS))
    prev = {e.get("id"): e for e in json.load(open(DEST, encoding="utf-8"))["files"] if str(e.get("id", "")).startswith(PREFIX)}
    entries, names = [], []
    for srcrel, grp, name, lang, role, unit, title in ITEMS:
        src = os.path.join(SRC, srcrel)
        dst = os.path.join(OUT, ZONE, grp, name + ".pdf")
        os.makedirs(os.path.dirname(dst), exist_ok=True)
        key = PREFIX + grp + "/" + name
        src_sha = file_sha(src)
        cf = None
        if srcrel in COMPRESS:
            pe = prev.get(key) or {}
            keep = (not FORCE and os.path.exists(dst) and (pe.get("compressed_from") or {}).get("sha256") == src_sha and file_sha(dst) == pe.get("sha256"))
            if not keep:
                compress(src, dst)
            sha = file_sha(dst)
            cf = {"sha256": src_sha, "bytes": os.path.getsize(src), "method": "macos-quartz-reduce-file-size (PDFKit · scripts/media/pdf_reduce.swift)",
                  "filter": "Reduce File Size.qfilter (ภาพ <=144ppi · JPEG q0.7)", "decision": "P-495 เจ้าของเลือก: ลด 5 ไฟล์ใหญ่ (media55b)"}
        else:
            if FORCE or not os.path.exists(dst) or os.path.getsize(dst) != os.path.getsize(src):
                shutil.copyfile(src, dst)
            sha = file_sha(dst)
            assert sha == src_sha, ("copy ไม่ตรงต้นฉบับ", src)
        facts = pdf_facts(dst)
        flags, hosts = scan(dst)
        risky = sorted(k for k in flags if k not in ("/URI", "/AcroForm"))
        assert not risky and not facts["pdfinfo_js"] and not facts["embedded_files"] and not facts["encrypted"], ("พบองค์ประกอบเสี่ยง", src, flags, facts)
        names.append(name + ".pdf")
        size = os.path.getsize(dst)
        entries.append({
            "id": key, "key": key, "key_normalized": key, "object_slug": None, "source": SOURCE, "kind": "download",
            "usage": "sh55-teaching-package", "category": "pdf", "mime": "application/pdf", "used_in": "5.5 Teaching Package (D74)",
            "group": grp, "role": role, "unit": unit, "title": title, "lang": lang, "lang_name": LANG[lang],
            "src": "media/src/2026-11-25/shared-histories/" + srcrel, "src_name": srcrel, "out": rel(dst), "out_name": name + ".pdf",
            "bytes": size, "src_bytes": os.path.getsize(src), "sha256": sha, "size_mb": round(size / 1_000_000, 1),
            "size_label": "PDF · %.1f MB" % (size / 1_000_000),
            "format_detail": "%PDF-" + facts["pdf_version"], "pages": facts["pages"], "page_size": facts["page_size"], "producer": facts["producer"],
            "security": {"magic_pdf": True, "javascript": False, "embedded_files": False, "launch": False, "open_action": False, "encrypted": False,
                         "acroform": "/AcroForm" in flags, "uri_links": flags.get("/URI", 0), "link_hosts": len(set(hosts)),
                         "file_scheme_links": hosts.count("file:")},
            "has_alpha": False, "within_limit": True,
        })
        if cf:
            entries[-1].update({"src_sha256": src_sha, "compressed_from": cf})
    assert len(set(names)) == len(names)
    raw = open(DEST, encoding="utf-8").read()
    doc = json.loads(raw)
    keep = [e for e in doc["files"] if not str(e.get("id", "")).startswith(PREFIX)]
    doc["files"] = keep + entries
    with open(DEST, "w", encoding="utf-8") as fh:
        json.dump(doc, fh, indent=2, ensure_ascii=False)
        if raw.endswith("\n"):
            fh.write("\n")
    print("sh55: %d entries · %.1f MB total" % (len(entries), sum(e["bytes"] for e in entries) / 1e6))


main()
