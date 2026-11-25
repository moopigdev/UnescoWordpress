// media55b: นับหน้า / รายการ outline (bookmark) / link annotation / internal-link (GoTo) / URL — usage: pdf_stats <file.pdf> → JSON
import Foundation
import PDFKit
guard CommandLine.arguments.count == 2, let doc = PDFDocument(url: URL(fileURLWithPath: CommandLine.arguments[1])) else { print("{}"); exit(1) }
func count(_ o: PDFOutline?) -> Int { guard let o = o else { return 0 }; var n = 0; for i in 0..<o.numberOfChildren { n += 1 + count(o.child(at: i)) }; return n }
var links = 0, urls = 0, goto = 0
for i in 0..<doc.pageCount { for an in doc.page(at: i)!.annotations where an.type == "Link" {
  links += 1; if an.url != nil { urls += 1 } else if an.destination != nil || an.action is PDFActionGoTo { goto += 1 } } }
print("{\"pages\":\(doc.pageCount),\"outline\":\(count(doc.outlineRoot)),\"links\":\(links),\"url_links\":\(urls),\"goto_links\":\(goto)}")
