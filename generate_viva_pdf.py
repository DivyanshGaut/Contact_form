from pathlib import Path


SOURCE = Path("PROJECT_VIVA_NOTES.md")
OUTPUT = Path("PROJECT_VIVA_NOTES.pdf")


def clean_line(line: str) -> str:
    text = line.rstrip("\n").replace("\t", "    ")
    replacements = [
        ("`", ""),
        ("### ", ""),
        ("## ", ""),
        ("# ", ""),
        ("- ", "- "),
    ]
    for old, new in replacements:
        text = text.replace(old, new)
    return text


def escape_pdf_text(text: str) -> str:
    return text.replace("\\", "\\\\").replace("(", "\\(").replace(")", "\\)")


def wrap_text(text: str, width: int = 92) -> list[str]:
    if not text:
        return [""]

    words = text.split(" ")
    lines: list[str] = []
    current = ""

    for word in words:
        candidate = word if not current else current + " " + word
        if len(candidate) <= width:
            current = candidate
        else:
            if current:
                lines.append(current)
            current = word

    if current:
        lines.append(current)

    return lines or [""]


def paginate(lines: list[str], lines_per_page: int = 46) -> list[list[str]]:
    pages: list[list[str]] = []
    page: list[str] = []

    for line in lines:
        if len(page) >= lines_per_page:
            pages.append(page)
            page = []
        page.append(line)

    if page:
        pages.append(page)

    return pages


def build_content_stream(page_lines: list[str], page_number: int, page_count: int) -> str:
    y = 790
    content: list[str] = ["BT", "/F1 11 Tf", "50 790 Td", "14 TL"]

    for i, line in enumerate(page_lines):
        safe = escape_pdf_text(line)
        if i == 0:
            content.append(f"({safe}) Tj")
        else:
            content.append("T*")
            content.append(f"({safe}) Tj")

    footer = f"Page {page_number} of {page_count}"
    content.extend([
        "ET",
        "BT",
        "/F1 10 Tf",
        "260 25 Td",
        f"({escape_pdf_text(footer)}) Tj",
        "ET",
    ])
    return "\n".join(content)


def create_pdf(text_lines: list[str]) -> bytes:
    pages = paginate(text_lines)
    objects: list[bytes] = []

    def add_object(data: str | bytes) -> int:
        if isinstance(data, str):
            data = data.encode("latin-1", errors="replace")
        objects.append(data)
        return len(objects)

    font_obj = add_object("<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>")

    content_ids: list[int] = []
    page_ids: list[int] = []

    placeholder_count = len(pages)
    for _ in range(placeholder_count):
        page_ids.append(0)

    for index, page in enumerate(pages, start=1):
        stream = build_content_stream(page, index, len(pages)).encode("latin-1", errors="replace")
        content_id = add_object(
            b"<< /Length " + str(len(stream)).encode("ascii") + b" >>\nstream\n" + stream + b"\nendstream"
        )
        content_ids.append(content_id)

    pages_obj_id = add_object("TEMP_PAGES")

    for i, content_id in enumerate(content_ids):
        page_obj = (
            f"<< /Type /Page /Parent {pages_obj_id} 0 R /MediaBox [0 0 595 842] "
            f"/Resources << /Font << /F1 {font_obj} 0 R >> >> /Contents {content_id} 0 R >>"
        )
        page_ids[i] = add_object(page_obj)

    kids = " ".join(f"{page_id} 0 R" for page_id in page_ids)
    objects[pages_obj_id - 1] = f"<< /Type /Pages /Kids [{kids}] /Count {len(page_ids)} >>".encode("latin-1")

    catalog_id = add_object(f"<< /Type /Catalog /Pages {pages_obj_id} 0 R >>")

    pdf = bytearray(b"%PDF-1.4\n")
    offsets = [0]

    for i, obj in enumerate(objects, start=1):
        offsets.append(len(pdf))
        pdf.extend(f"{i} 0 obj\n".encode("ascii"))
        pdf.extend(obj)
        pdf.extend(b"\nendobj\n")

    xref_start = len(pdf)
    pdf.extend(f"xref\n0 {len(objects) + 1}\n".encode("ascii"))
    pdf.extend(b"0000000000 65535 f \n")
    for offset in offsets[1:]:
        pdf.extend(f"{offset:010} 00000 n \n".encode("ascii"))

    trailer = (
        f"trailer\n<< /Size {len(objects) + 1} /Root {catalog_id} 0 R >>\n"
        f"startxref\n{xref_start}\n%%EOF"
    )
    pdf.extend(trailer.encode("ascii"))
    return bytes(pdf)


raw_lines = SOURCE.read_text(encoding="utf-8").splitlines()
prepared_lines: list[str] = []

for raw in raw_lines:
    cleaned = clean_line(raw)
    if cleaned.strip() == "":
        prepared_lines.append("")
        continue
    prepared_lines.extend(wrap_text(cleaned))

OUTPUT.write_bytes(create_pdf(prepared_lines))
print(f"Created {OUTPUT}")
