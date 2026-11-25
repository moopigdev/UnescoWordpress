// media55b: ลดขนาด PDF ด้วย macOS Quartz filter (PDFKit) — usage: pdf_reduce <in.pdf> <out.pdf> <filter.qfilter>
// ภาพ <=144ppi JPEG q0.7 (ตามค่าใน /System/Library/Filters/Reduce File Size.qfilter) · ไม่แก้ต้นฉบับ
import Foundation
import PDFKit
import Quartz
let a = CommandLine.arguments
guard a.count == 4, let filt = QuartzFilter(url: URL(fileURLWithPath: a[3])),
      let doc = PDFDocument(url: URL(fileURLWithPath: a[1])) else { print("open fail"); exit(1) }
let ok = doc.write(to: URL(fileURLWithPath: a[2]), withOptions: [PDFDocumentWriteOption(rawValue: "QuartzFilter"): filt])
print(ok ? "ok" : "fail"); exit(ok ? 0 : 1)
