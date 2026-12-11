import docx
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_ALIGN_VERTICAL
from docx.oxml import OxmlElement, parse_xml
from docx.oxml.ns import nsdecls, qn
import shutil, os

def create_document():
    doc = docx.Document()

    # 1. Page Margins (Standard Academic: Top 2cm, Bottom 2cm, Left 3cm, Right 2cm or 1 inch)
    sections = doc.sections
    for section in sections:
        section.top_margin = Inches(1)
        section.bottom_margin = Inches(1)
        section.left_margin = Inches(1.2)
        section.right_margin = Inches(1)

    # Base Styles
    style_normal = doc.styles['Normal']
    style_normal.font.name = 'Times New Roman'
    style_normal.font.size = Pt(12)
    style_normal.font.color.rgb = RGBColor(30, 30, 30)

    def set_cell_background(cell, fill_hex):
        tcPr = cell._tc.get_or_add_tcPr()
        shd = parse_xml(f'<w:shd {nsdecls("w")} w:fill="{fill_hex}"/>')
        tcPr.append(shd)

    def set_cell_margins(cell, top=120, bottom=120, left=180, right=180):
        tcPr = cell._tc.get_or_add_tcPr()
        tcMar = parse_xml(f'<w:tcMar {nsdecls("w")}><w:top w:w="{top}" w:type="dxa"/><w:bottom w:w="{bottom}" w:type="dxa"/><w:left w:w="{left}" w:type="dxa"/><w:right w:w="{right}" w:type="dxa"/></w:tcMar>')
        tcPr.append(tcMar)

    def set_table_borders(table, color="CCCCCC"):
        tblPr = table._tbl.tblPr
        borders = parse_xml(
            f'<w:tblBorders {nsdecls("w")}>'
            f'<w:top w:val="single" w:sz="6" w:space="0" w:color="{color}"/>'
            f'<w:bottom w:val="single" w:sz="6" w:space="0" w:color="{color}"/>'
            f'<w:left w:val="none"/>'
            f'<w:right w:val="none"/>'
            f'<w:insideH w:val="single" w:sz="4" w:space="0" w:color="{color}"/>'
            f'<w:insideV w:val="none"/>'
            f'</w:tblBorders>'
        )
        tblPr.append(borders)

    def format_row(row, is_header=False, bg_color=None):
        for cell in row.cells:
            cell.vertical_alignment = WD_ALIGN_VERTICAL.CENTER
            set_cell_margins(cell, top=100, bottom=100, left=150, right=150)
            if bg_color:
                set_cell_background(cell, bg_color)
            for p in cell.paragraphs:
                p.paragraph_format.line_spacing = 1.2
                p.paragraph_format.space_before = Pt(3)
                p.paragraph_format.space_after = Pt(3)
                for r in p.runs:
                    r.font.name = 'Times New Roman'
                    if is_header:
                        r.font.bold = True
                        r.font.size = Pt(10.5)
                        r.font.color.rgb = RGBColor(255, 255, 255)
                    else:
                        r.font.size = Pt(10.5)
                        r.font.color.rgb = RGBColor(35, 35, 35)

    def add_p(text, bold=False, italic=False, size=12, align=WD_ALIGN_PARAGRAPH.JUSTIFY, space_after=6, space_before=0, color=(30, 30, 30)):
        p = doc.add_paragraph()
        p.alignment = align
        p.paragraph_format.line_spacing = 1.25
        p.paragraph_format.space_after = Pt(space_after)
        p.paragraph_format.space_before = Pt(space_before)
        run = p.add_run(text)
        run.bold = bold
        run.italic = italic
        run.font.name = 'Times New Roman'
        run.font.size = Pt(size)
        run.font.color.rgb = RGBColor(*color)
        return p

    def add_h1(text):
        p = doc.add_paragraph()
        p.paragraph_format.space_before = Pt(18)
        p.paragraph_format.space_after = Pt(8)
        p.paragraph_format.keep_with_next = True
        run = p.add_run(text)
        run.bold = True
        run.font.name = 'Times New Roman'
        run.font.size = Pt(15)
        run.font.color.rgb = RGBColor(16, 54, 94) # Deep Navy
        return p

    def add_h2(text):
        p = doc.add_paragraph()
        p.paragraph_format.space_before = Pt(12)
        p.paragraph_format.space_after = Pt(6)
        p.paragraph_format.keep_with_next = True
        run = p.add_run(text)
        run.bold = True
        run.font.name = 'Times New Roman'
        run.font.size = Pt(13)
        run.font.color.rgb = RGBColor(31, 78, 121)
        return p

    def add_h3(text):
        p = doc.add_paragraph()
        p.paragraph_format.space_before = Pt(8)
        p.paragraph_format.space_after = Pt(4)
        p.paragraph_format.keep_with_next = True
        run = p.add_run(text)
        run.bold = True
        run.font.name = 'Times New Roman'
        run.font.size = Pt(12)
        run.font.color.rgb = RGBColor(50, 50, 50)
        return p

    def add_code_block(code_text):
        table = doc.add_table(rows=1, cols=1)
        table.alignment = WD_TABLE_ALIGNMENT.CENTER
        cell = table.cell(0, 0)
        cell.width = Inches(6.5)
        set_cell_background(cell, "F4F6F8")
        set_cell_margins(cell, top=140, bottom=140, left=180, right=180)
        
        # Border for code block
        tcPr = cell._tc.get_or_add_tcPr()
        borders = parse_xml(f'<w:tcBorders {nsdecls("w")}><w:left w:val="single" w:sz="18" w:space="0" w:color="1F4E79"/><w:top w:val="none"/><w:right w:val="none"/><w:bottom w:val="none"/></w:tcBorders>')
        tcPr.append(borders)
        
        p = cell.paragraphs[0]
        p.paragraph_format.line_spacing = 1.15
        p.paragraph_format.space_before = Pt(2)
        p.paragraph_format.space_after = Pt(2)
        run = p.add_run(code_text)
        run.font.name = 'Consolas'
        run.font.size = Pt(9.5)
        run.font.color.rgb = RGBColor(40, 40, 40)
        
        # Spacer
        sp = doc.add_paragraph()
        sp.paragraph_format.space_after = Pt(6)

    def add_callout(text, title="LƯU Ý THIẾT KẾ:"):
        table = doc.add_table(rows=1, cols=1)
        table.alignment = WD_TABLE_ALIGNMENT.CENTER
        cell = table.cell(0, 0)
        cell.width = Inches(6.5)
        set_cell_background(cell, "EBF3FB")
        set_cell_margins(cell, top=120, bottom=120, left=160, right=160)
        
        tcPr = cell._tc.get_or_add_tcPr()
        borders = parse_xml(f'<w:tcBorders {nsdecls("w")}><w:left w:val="single" w:sz="24" w:space="0" w:color="2B579A"/><w:top w:val="none"/><w:right w:val="none"/><w:bottom w:val="none"/></w:tcBorders>')
        tcPr.append(borders)
        
        p = cell.paragraphs[0]
        p.paragraph_format.line_spacing = 1.2
        r_title = p.add_run(title + " ")
        r_title.bold = True
        r_title.font.name = 'Times New Roman'
        r_title.font.size = Pt(10.5)
        r_title.font.color.rgb = RGBColor(16, 54, 94)
        
        r_body = p.add_run(text)
        r_body.font.name = 'Times New Roman'
        r_body.font.size = Pt(10.5)
        r_body.font.color.rgb = RGBColor(30, 30, 30)

        sp = doc.add_paragraph()
        sp.paragraph_format.space_after = Pt(6)

    # =========================================================================
    # TRANG BÌA (COVER PAGE)
    # =========================================================================
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.space_after = Pt(4)
    r = p.add_run("BỘ GIÁO DỤC VÀ ĐÀO TẠO — TRƯỜNG ĐẠI HỌC DUY TÂN")
    r.font.name = 'Times New Roman'
    r.font.size = Pt(11)
    r.bold = True
    r.font.color.rgb = RGBColor(60, 60, 60)

    p2 = doc.add_paragraph()
    p2.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p2.paragraph_format.space_after = Pt(28)
    r2 = p2.add_run("KHOA CÔNG NGHỆ THÔNG TIN")
    r2.font.name = 'Times New Roman'
    r2.font.size = Pt(13)
    r2.bold = True
    r2.font.color.rgb = RGBColor(16, 54, 94)

    # Decorative separator
    p_line = doc.add_paragraph()
    p_line.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p_line.paragraph_format.space_after = Pt(36)
    r_line = p_line.add_run("─────────── ★ ───────────")
    r_line.font.color.rgb = RGBColor(180, 180, 180)

    p3 = doc.add_paragraph()
    p3.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p3.paragraph_format.space_after = Pt(8)
    r3 = p3.add_run("BÁO CÁO ĐỒ ÁN MÔN HỌC")
    r3.font.name = 'Times New Roman'
    r3.font.size = Pt(15)
    r3.bold = True
    r3.font.color.rgb = RGBColor(70, 70, 70)

    p4 = doc.add_paragraph()
    p4.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p4.paragraph_format.space_after = Pt(12)
    r4 = p4.add_run("HỌC PHẦN: TÍCH HỢP HỆ THỐNG (SE 445)")
    r4.font.name = 'Times New Roman'
    r4.font.size = Pt(17)
    r4.bold = True
    r4.font.color.rgb = RGBColor(16, 54, 94)

    p_cs = doc.add_paragraph()
    p_cs.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p_cs.paragraph_format.space_after = Pt(24)
    r_cs = p_cs.add_run("CASE STUDY 02: PHÂN TÍCH YÊU CẦU VÀ THIẾT KẾ KIẾN TRÚC TÍCH HỢP")
    r_cs.font.name = 'Times New Roman'
    r_cs.font.size = Pt(14)
    r_cs.bold = True
    r_cs.font.color.rgb = RGBColor(192, 0, 0) # Highlight Red

    # Topic Box
    t_box = doc.add_table(rows=1, cols=1)
    t_box.alignment = WD_TABLE_ALIGNMENT.CENTER
    c_box = t_box.cell(0, 0)
    c_box.width = Inches(6.4)
    set_cell_background(c_box, "F8FAFC")
    set_cell_margins(c_box, top=160, bottom=160, left=200, right=200)
    
    tcPr = c_box._tc.get_or_add_tcPr()
    borders = parse_xml(f'<w:tcBorders {nsdecls("w")}><w:left w:val="single" w:sz="18" w:space="0" w:color="1F4E79"/><w:top w:val="single" w:sz="6" w:space="0" w:color="D3D3D3"/><w:right w:val="single" w:sz="6" w:space="0" w:color="D3D3D3"/><w:bottom w:val="single" w:sz="6" w:space="0" w:color="D3D3D3"/></w:tcBorders>')
    tcPr.append(borders)
    
    p_de = c_box.paragraphs[0]
    p_de.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p_de.paragraph_format.line_spacing = 1.3
    r_detai_lbl = p_de.add_run("ĐỀ TÀI:\n")
    r_detai_lbl.bold = True
    r_detai_lbl.font.size = Pt(11)
    r_detai_lbl.font.color.rgb = RGBColor(80, 80, 80)
    
    r_detai = p_de.add_run("XÂY DỰNG VÀ TÍCH HỢP HỆ THỐNG TRỢ LÝ HỌC TẬP THÔNG MINH\nỨNG DỤNG AI HỖ TRỢ SINH VIÊN\n")
    r_detai.bold = True
    r_detai.font.size = Pt(13.5)
    r_detai.font.color.rgb = RGBColor(16, 54, 94)
    
    r_sub = p_de.add_run("(Requirement Specification • Architecture Design • Data Model & Event Schema)")
    r_sub.italic = True
    r_sub.font.size = Pt(10)
    r_sub.font.color.rgb = RGBColor(100, 100, 100)

    # Info table at cover
    doc.add_paragraph().paragraph_format.space_before = Pt(40)
    
    t_info = doc.add_table(rows=8, cols=2)
    t_info.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_borders(t_info, "E0E0E0")
    
    meta_info = [
        ("Giảng viên hướng dẫn:", "ThS. Nguyễn Minh Nhật"),
        ("Học phần / Mã lớp:", "Tích hợp Hệ thống — SE 445"),
        ("Nhóm thực hiện:", "Nhóm 13 — Lớp SE 445"),
        ("Sinh viên 1 (Nhóm trưởng / Scrum Master):", "Trần Văn Lộc — MSSV: 29211165357"),
        ("Sinh viên 2:", "Tống Minh Khuê — MSSV: 29211165235"),
        ("Sinh viên 3:", "Trần Lê Phúc Hào — MSSV: 29211360675"),
        ("Sinh viên 4:", "Đinh Hữu Phong — MSSV: 29219165253"),
        ("Sinh viên 5:", "Nguyễn Đức Anh — MSSV: 29211163324")
    ]
    
    for idx, (label, val) in enumerate(meta_info):
        row = t_info.rows[idx]
        row.cells[0].width = Inches(2.8)
        row.cells[1].width = Inches(3.6)
        row.cells[0].paragraphs[0].text = label
        row.cells[1].paragraphs[0].text = val
        format_row(row, is_header=False, bg_color="FFFFFF" if idx % 2 == 0 else "F9FBFD")
        row.cells[0].paragraphs[0].runs[0].font.bold = True

    p_loc = doc.add_paragraph()
    p_loc.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p_loc.paragraph_format.space_before = Pt(48)
    r_loc = p_loc.add_run("Đà Nẵng, tháng 11 năm 2026")
    r_loc.italic = True
    r_loc.font.size = Pt(11)

    doc.add_page_break()

    # =========================================================================
    # THÔNG TIN DỰ ÁN & LỊCH SỬ PHIÊN BẢN
    # =========================================================================
    add_h1("THÔNG TIN DỰ ÁN VÀ LỊCH SỬ PHIÊN BẢN")
    add_p("Bảng 0.1: Thông tin tổng quan dự án (Project Information)", bold=True, size=11, color=(16, 54, 94))
    
    t_pinfo = doc.add_table(rows=7, cols=2)
    t_pinfo.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_borders(t_pinfo, "C0C0C0")
    
    pinfo_data = [
        ("Tên đề tài", "Xây dựng và tích hợp hệ thống trợ lý học tập thông minh ứng dụng AI hỗ trợ sinh viên"),
        ("Giai đoạn báo cáo", "Case Study 02: Phân tích yêu cầu và Thiết kế kiến trúc tích hợp (System Analysis & Integration Architecture)"),
        ("Học phần / Mã lớp", "Tích hợp Hệ thống — SE 445 (Khoa Công nghệ Thông tin, Đại học Duy Tân)"),
        ("Giảng viên hướng dẫn", "ThS. Nguyễn Minh Nhật"),
        ("Nhóm thực hiện", "Nhóm 13 (Trần Văn Lộc - 29211165357, Tống Minh Khuê - 29211165235, Trần Lê Phúc Hào - 29211360675, Đinh Hữu Phong - 29219165253, Nguyễn Đức Anh - 29211163324)"),
        ("Thời gian thực hiện", "Tháng 10/2026 – Tháng 11/2026"),
        ("Sản phẩm bàn giao", "Tài liệu Đặc tả Yêu cầu (Requirement Specification) & Thiết kế Kiến trúc Tích hợp (Architecture Design, API Contract, Event Schema, Data Model 5 Database)")
    ]
    for idx, (k, v) in enumerate(pinfo_data):
        row = t_pinfo.rows[idx]
        row.cells[0].width = Inches(2.2)
        row.cells[1].width = Inches(4.3)
        row.cells[0].paragraphs[0].text = k
        row.cells[1].paragraphs[0].text = v
        format_row(row, is_header=False, bg_color="F2F4F7" if idx % 2 == 0 else "FFFFFF")
        row.cells[0].paragraphs[0].runs[0].font.bold = True

    add_p("\nBảng 0.2: Lịch sử phiên bản tài liệu (Revision History)", bold=True, size=11, color=(16, 54, 94))
    t_rev = doc.add_table(rows=4, cols=4)
    t_rev.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_borders(t_rev, "C0C0C0")
    
    rev_headers = ["Phiên bản", "Ngày cập nhật", "Nội dung thay đổi chính", "Người thực hiện"]
    for i, h in enumerate(rev_headers):
        t_rev.rows[0].cells[i].paragraphs[0].text = h
    format_row(t_rev.rows[0], is_header=True, bg_color="1F4E79")

    rev_rows = [
        ("1.0", "10/2026", "Hoàn thiện Case Study 01: Khảo sát hiện trạng As-Is (Point-to-Point) và đề xuất mô hình kiến trúc mục tiêu.", "Nhóm 13"),
        ("1.1", "11/2026", "Xây dựng đặc tả yêu cầu chức năng (FR), phi chức năng (NFR) và khung hợp đồng API/Event cho Case Study 02.", "Nhóm 13"),
        ("2.0", "11/2026", "Chuẩn hóa hoàn thiện Case Study 02: Kiến trúc 4 tầng Polyglot Microservices, Sequence Diagram, Ma trận tích hợp, API Contract, Event Schema RabbitMQ, Lược đồ 5 Database logic và lộ trình chuẩn sang Case Study 03–04.", "Nhóm 13")
    ]
    for idx, r_data in enumerate(rev_rows, 1):
        row = t_rev.rows[idx]
        for c_idx, val in enumerate(r_data):
            row.cells[c_idx].paragraphs[0].text = val
        format_row(row, is_header=False, bg_color="FFFFFF" if idx % 2 == 1 else "F9FBFD")

    doc.add_page_break()

    # =========================================================================
    # CHƯƠNG 1
    # =========================================================================
    add_h1("CHƯƠNG 1. TỔNG QUAN BÀI TOÁN VÀ PHÂN TÍCH NGHIỆP VỤ CÁC PHÂN HỆ")
    
    add_h2("1.1. Kế thừa từ Case Study 01 và phạm vi Case Study 02")
    add_p("Trong Case Study 01 (Vòng đời Hệ thống Tích hợp), Nhóm 13 đã khảo sát hiện trạng kiến trúc Point-to-Point giữa Hệ thống Quản lý Học tập (LMS) với Trợ lý Học tập Thông minh ứng dụng AI, đồng thời đề xuất định hướng kết hợp API-led Connectivity, Event-Driven Architecture (EDA) và Global API Gateway. Bước sang Case Study 02, nhóm đi sâu vào giai đoạn Phân tích yêu cầu và Thiết kế kiến trúc chi tiết nhằm tạo ra bản thiết kế hoàn chỉnh làm cơ sở triển khai mã nguồn, container hóa ở Case Study 03 và phát triển dashboard giám sát ở Case Study 04.")
    add_p("Phạm vi của tài liệu Case Study 02 tập trung hoàn toàn vào hai sản phẩm đầu ra cốt lõi là Đặc tả Yêu cầu (Requirement Specification) và Thiết kế Kiến trúc Tích hợp (Architecture Design — gồm sơ đồ 4 tầng, luồng đồng bộ/bất đồng bộ, hợp đồng API, Event Schema và mô hình dữ liệu 5 database). Việc lập trình chi tiết microservices, viết Dockerfile, cấu hình Docker Compose và chạy kiểm thử demo sẽ được thực hiện đồng bộ ở giai đoạn Case Study 03–04 theo đúng tiến độ học phần.")

    add_h2("1.2. Phân tích nghiệp vụ 5 phân hệ lõi và ánh xạ mô hình tham chiếu")
    add_p("Trong bài toán hệ sinh thái giáo dục số ứng dụng AI hỗ trợ sinh viên, nghiệp vụ học tập và cá nhân hóa được phân tách thành 5 phân hệ độc lập có trách nhiệm tương đương với 5 hệ thống nghiệp vụ điển hình trong mô hình tích hợp doanh nghiệp đa kênh:")
    
    add_p("Bảng 1.1: Phân tích nghiệp vụ 5 phân hệ lõi và ánh xạ theo mô hình tích hợp tham chiếu", bold=True, size=11, color=(16, 54, 94))
    t_core = doc.add_table(rows=6, cols=3)
    t_core.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_borders(t_core, "C0C0C0")
    
    c_headers = ["Phân hệ trong đề tài Nhóm 13", "Tương đương mô hình tham chiếu", "Phạm vi nghiệp vụ và dữ liệu sở hữu"]
    for i, h in enumerate(c_headers):
        t_core.rows[0].cells[i].paragraphs[0].text = h
    format_row(t_core.rows[0], is_header=True, bg_color="1F4E79")

    core_data = [
        ("1. Student & Course Management (LMS System API)", "WMS (Quản lý nguồn lực / Tồn kho)", "Quản lý danh mục khóa học, học liệu, sinh viên đăng ký và hạn mức lượt làm bài (quota). Đóng vai trò nguồn dữ liệu chân lý (Source of Truth) về quyền và số lượt dự thi."),
        ("2. Assessment / Quiz System (Assessment Process API)", "Order Processing / POS Core", "Quản lý đề kiểm tra, tiếp nhận bài nộp từ sinh viên, xác thực điều kiện làm bài, chấm điểm phía server, quản lý Transactional Outbox và điều phối quy trình hậu cần sau nộp bài."),
        ("3. Learning Progress System (Progress System API)", "CRM (Hồ sơ & Tích lũy lịch sử)", "Consumer ghi nhận lịch sử hoàn thành bài kiểm tra, điểm số theo thời gian và tổng hợp tiến độ hoàn thành khóa học của từng sinh viên."),
        ("4. AI Learning Assistant (AI Assistant System API)", "AI Engine / Analytics Service", "Phân tích kết quả bài làm và các câu sai để nhận diện điểm mạnh/điểm yếu, sinh lộ trình ôn tập cá nhân hóa và hỗ trợ hỏi đáp học thuật qua AI Chat (RAG Engine)."),
        ("5. Notification & Client Channels (Notification System API)", "TMS & Multi-channel E-commerce", "Cung cấp 3 kênh tương tác đầu cuối (Web App, Mobile App, AI Chat Interface) và hệ thống chuyển phát thông báo kết quả, cảnh báo tiến độ học tập đến sinh viên.")
    ]
    for idx, row_vals in enumerate(core_data, 1):
        row = t_core.rows[idx]
        for c_idx, val in enumerate(row_vals):
            row.cells[c_idx].paragraphs[0].text = val
        format_row(row, is_header=False, bg_color="FFFFFF" if idx % 2 == 1 else "F9FBFD")

    add_h2("1.3. Hiện trạng Point-to-Point (As-Is) và các bài toán tích hợp cần giải quyết")
    add_p("Theo phân tích kiến trúc hiện trạng (As-Is) từ Case Study 01, các phân hệ giáo dục đang kết nối trực tiếp dạng Point-to-Point và cùng truy vấn vào một cơ sở dữ liệu tập trung. Mô hình này bộc lộ 5 bài toán kỹ thuật trọng yếu cần giải quyết ở cấp độ kiến trúc:")
    
    pts = [
        ("1. Độ trễ đồng bộ dữ liệu: ", "Dữ liệu điểm số và tài liệu từ LMS sang AI đồng bộ thủ công hoặc chạy theo lô (batch), tạo độ trễ lớn khiến AI tư vấn thiếu chính xác so với tiến độ thực tế của sinh viên."),
        ("2. Nút thắt cổ chai cơ sở dữ liệu lõi: ", "Các truy vấn liên tục từ module AI và các kênh Web/Mobile dồn trực tiếp vào cơ sở dữ liệu lõi của LMS trong mùa thi cử dễ gây quá tải, ảnh hưởng toàn bộ hệ thống đào tạo."),
        ("3. Thiếu lớp kiểm soát biên thống nhất: ", "Thiếu điểm truy cập tập trung (Single Entry Point) để áp dụng chính sách giới hạn tần suất (Rate Limiting), kiểm soát chi phí gọi AI và gắn mã truy vết request xuyên suốt."),
        ("4. Phụ thuộc chặt về trạng thái sống/chết: ", "Tác vụ phân tích AI và gửi thông báo có thời gian xử lý biến động; nếu ghép nối đồng bộ vào luồng nộp bài sẽ giữ kết nối HTTP quá lâu và khiến lỗi từ AI làm sập luôn tính năng nộp bài."),
        ("5. Rủi ro sai lệch dữ liệu phân tán: ", "Cơ chế đọc số lượt làm bài rồi cập nhật sau (read-then-write) dễ phát sinh tranh chấp đồng thời (Race Condition) dẫn đến vượt quota; đồng thời sự kiện gửi lặp trên mạng có thể gây trừ lượt hoặc gửi thông báo nhiều lần nếu thiếu chống trùng (Idempotency).")
    ]
    for title, desc in pts:
        p = doc.add_paragraph()
        p.paragraph_format.line_spacing = 1.25
        p.paragraph_format.space_after = Pt(4)
        r_t = p.add_run(title)
        r_t.bold = True
        r_t.font.name = 'Times New Roman'
        r_t.font.size = Pt(11)
        r_d = p.add_run(desc)
        r_d.font.name = 'Times New Roman'
        r_d.font.size = Pt(11)

    add_h2("1.4. Mục tiêu thiết kế và sản phẩm bàn giao")
    add_p("Bản thiết kế Case Study 02 của Nhóm 13 hướng đến hình thành Nền tảng Tích hợp Thống nhất (Unified Integration Platform) định hướng mã nguồn mở với chi phí hạ tầng 0 VNĐ, đáp ứng 5 mục tiêu cụ thể:")
    add_p("• Thiết kế Global API Gateway làm cửa ngõ duy nhất phục vụ đồng thời 3 kênh Web App, Mobile App và AI Chat Interface, kiểm soát lưu lượng ở mức 100 request/phút/IP.\n• Tách bạch hoàn toàn luồng đồng bộ (tra cứu khóa học, kiểm tra và giữ quota nguyên tử) với luồng bất đồng bộ (cập nhật tiến độ, phân tích AI, gửi thông báo) qua Event Broker RabbitMQ.\n• Nâng cấp kiến trúc lưu trữ từ cơ sở dữ liệu tập trung sang mô hình Database per Service (5 cơ sở dữ liệu logic tách biệt: course_db, assessment_db, progress_db, ai_db, notify_db) nhằm bảo vệ tuyệt đối hệ thống lõi LMS.\n• Chuẩn hóa trọn bộ Hợp đồng API (API Contract), Hợp đồng Sự kiện (Event Schema), Mô hình Dữ liệu (Data Model) và các cơ chế chịu lỗi (Atomic Quota Update, Transactional Outbox, Idempotency, Retry + DLQ).\n• Định vị rõ phạm vi ứng dụng AI cả ở chiều hỗ trợ sinh viên (AI Learning Assistant) lẫn chiều hỗ trợ phát triển/vận hành (Data Mapping, Test Case, Log Analysis).")

    # =========================================================================
    # CHƯƠNG 2
    # =========================================================================
    add_h1("CHƯƠNG 2. ĐẶC TẢ YÊU CẦU HỆ THỐNG (REQUIREMENT SPECIFICATION)")
    
    add_h2("2.1. Tác nhân và phân định trách nhiệm các thành phần")
    add_p("Dựa trên phạm vi 3 kênh người dùng và 5 phân hệ đã xác định từ Case Study 01, bảng dưới đây phân định ranh giới trách nhiệm rõ ràng cho từng tác nhân và thành phần kiến trúc:")
    
    add_p("Bảng 2.1: Danh sách tác nhân và phân định trách nhiệm hệ thống", bold=True, size=11, color=(16, 54, 94))
    t_actor = doc.add_table(rows=11, cols=2)
    t_actor.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_borders(t_actor, "C0C0C0")
    
    t_actor.rows[0].cells[0].paragraphs[0].text = "Tác nhân / Thành phần"
    t_actor.rows[0].cells[1].paragraphs[0].text = "Vai trò và ranh giới trách nhiệm"
    format_row(t_actor.rows[0], is_header=True, bg_color="1F4E79")

    actor_data = [
        ("Sinh viên (Student)", "Tra cứu thông tin khóa học, kiểm tra lượt làm bài, làm và nộp bài kiểm tra, theo dõi tiến độ học tập, xem gợi ý lộ trình ôn tập AI và đặt câu hỏi học thuật."),
        ("Client Channels (Web / Mobile / AI Chat)", "Ba kênh đầu cuối gửi yêu cầu HTTP/REST JSON qua API Gateway, hiển thị trạng thái trung gian (PROCESSING) và truy vấn trạng thái kết quả tổng hợp."),
        ("Global API Gateway", "Cửa ngõ biên duy nhất; thực hiện định tuyến (Routing), giới hạn tần suất (Rate Limiting 100 req/phút/IP — HTTP 429), xác thực đầu vào và sinh mã X-Request-ID."),
        ("Experience APIs", "Chuẩn hóa và tối ưu hóa cấu trúc dữ liệu trả về phù hợp với từng kênh riêng biệt: Web Experience API, Mobile Experience API và AI Chat Experience API."),
        ("Assessment Process API", "Tầng điều phối quy trình nộp bài: kiểm tra hợp lệ dữ liệu, gọi giữ quota đồng bộ sang Course API, chấm điểm server-side, lưu submission + outbox, phát sự kiện và tổng hợp trạng thái."),
        ("Course / LMS System API", "Sở hữu dữ liệu khóa học và hạn mức lượt làm bài (quota); thực hiện thao tác giữ chỗ/trừ quota nguyên tử và hoàn trả quota khi quy trình thất bại."),
        ("Learning Progress API", "Consumer độc lập lắng nghe sự kiện hoàn thành bài thi để ghi nhận lịch sử điểm số và cập nhật tiến độ học tập của sinh viên."),
        ("AI Learning Assistant API", "Consumer phân tích bài nộp để xác định điểm mạnh/điểm yếu và tạo lộ trình ôn tập cá nhân hóa; đồng thời phục vụ truy vấn hỏi đáp từ kênh AI Chat."),
        ("Notification System API", "Consumer khởi tạo và lưu trữ thông báo kết quả bài kiểm tra cùng đề xuất học tập để đẩy về thiết bị sinh viên."),
        ("RabbitMQ Event Broker", "Trung gian lưu đệm bền vững (durable) phân phối sự kiện bất đồng bộ qua Topic Exchange tới 4 hàng đợi độc lập và định tuyến message lỗi sang DLQ.")
    ]
    for idx, (k, v) in enumerate(actor_data, 1):
        row = t_actor.rows[idx]
        row.cells[0].width = Inches(2.2)
        row.cells[1].width = Inches(4.3)
        row.cells[0].paragraphs[0].text = k
        row.cells[1].paragraphs[0].text = v
        format_row(row, is_header=False, bg_color="FFFFFF" if idx % 2 == 1 else "F9FBFD")
        row.cells[0].paragraphs[0].runs[0].font.bold = True

    add_h2("2.2. Quy tắc nghiệp vụ cốt lõi (Business Rules)")
    br_list = [
        ("BR01 – Kiểm soát điều kiện dự thi: ", "Hệ thống chỉ chấp nhận bài nộp khi mã khóa học hợp lệ và sinh viên còn ít nhất 1 lượt làm bài khả dụng (remaining_attempts >= 1)."),
        ("BR02 – Tính điểm tin cậy phía Server: ", "Không chấp nhận điểm số do phía client gửi lên như kết quả tin cậy. Điểm số phải được tính toán và xác nhận bởi Assessment Process API ở phía server trước khi phát sự kiện."),
        ("BR03 – Giữ quota nguyên tử: ", "Lượt làm bài (quota) phải được giữ chỗ và trừ ngay tại thời điểm tiếp nhận bài bằng câu lệnh cập nhật có điều kiện nguyên tử để loại bỏ hoàn toàn nguy cơ vượt hạn mức khi nhiều request đến cùng lúc."),
        ("BR04 – Không báo thành công giả và bù trừ lỗi: ", "Khi hạ tầng Event Broker gián đoạn khiến sự kiện không thể bảo đảm phát đi an toàn, hệ thống tuyệt đối không trả HTTP 202 giả; phải đánh dấu bài nộp FAILED, thực hiện bù trừ hoàn lại lượt làm bài cho sinh viên và trả lỗi HTTP 503 Service Unavailable."),
        ("BR05 – Chống xử lý trùng lặp: ", "Mọi consumer phải đảm bảo tính lũy đẳng (Idempotency): cùng một eventId hoặc submissionId bị giao nhận lại nhiều lần không được phép trừ quota, cộng tiến độ, sinh đề xuất AI hay gửi thông báo lần thứ hai."),
        ("BR06 – Tổng hợp trạng thái thực chất: ", "Trạng thái bài nộp chỉ chuyển từ PROCESSING sang COMPLETED khi toàn bộ các tác vụ hậu cần bắt buộc (Course, Progress, AI, Notification) đã hoàn tất thành công."),
        ("BR07 – Ranh giới quyền hạn của AI: ", "AI Learning Assistant chỉ cung cấp nhận xét và lộ trình ôn tập mang tính tham khảo hỗ trợ người học, không có quyền tự ý chỉnh sửa điểm số chính thức hoặc trạng thái học vụ trên LMS.")
    ]
    for b_title, b_desc in br_list:
        p = doc.add_paragraph()
        p.paragraph_format.line_spacing = 1.25
        p.paragraph_format.space_after = Pt(4)
        r_t = p.add_run(b_title)
        r_t.bold = True
        r_t.font.name = 'Times New Roman'
        r_t.font.size = Pt(11)
        r_d = p.add_run(b_desc)
        r_d.font.name = 'Times New Roman'
        r_d.font.size = Pt(11)

    add_h2("2.3. Yêu cầu chức năng (Functional Requirements — FR01–FR10)")
    add_p("Bảng 2.2: Danh mục đặc tả Yêu cầu Chức năng (FR01–FR10)", bold=True, size=11, color=(16, 54, 94))
    
    t_fr = doc.add_table(rows=11, cols=3)
    t_fr.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_borders(t_fr, "C0C0C0")
    
    fr_headers = ["Mã", "Yêu cầu chức năng", "Đặc tả hành vi mong đợi của hệ thống"]
    for i, h in enumerate(fr_headers):
        t_fr.rows[0].cells[i].paragraphs[0].text = h
    format_row(t_fr.rows[0], is_header=True, bg_color="1F4E79")

    fr_data = [
        ("FR01", "Tra cứu khóa học & quota", "Cho phép tra cứu thông tin khóa học và số lượt làm bài còn lại theo thời gian thực qua GET /api/courses/{courseId}; trả 404 nếu khóa học không tồn tại."),
        ("FR02", "Tiếp nhận & xác thực bài nộp", "Tiếp nhận bài kiểm tra qua POST /api/submissions, kiểm tra trường bắt buộc và mảng answers (sai/rỗng trả 400), sinh mã submissionId và correlationId duy nhất."),
        ("FR03", "Giữ quota đồng bộ", "Gọi đồng bộ sang Course System API để giữ và trừ lượt làm bài nguyên tử trước khi xác nhận bài nộp; trả ngay HTTP 409 (ATTEMPTS_EXCEEDED) nếu hết lượt."),
        ("FR04", "Phát sự kiện bất đồng bộ", "Ghi nhận bài nộp cùng bản ghi outbox trong cùng transaction, phát sự kiện quiz.completed tới RabbitMQ kèm Publisher Confirm và trả ngay HTTP 202 Accepted."),
        ("FR05", "Cập nhật tiến độ học tập", "Learning Progress consumer lắng nghe quiz.completed và cập nhật lịch sử hoàn thành, điểm số bài kiểm tra vào cơ sở dữ liệu progress_db."),
        ("FR06", "Phân tích & gợi ý lộ trình AI", "AI Learning Assistant consumer phân tích kết quả và câu sai, sinh nhận xét điểm mạnh/yếu, lập kế hoạch ôn tập vào ai_db và phát sự kiện ai.recommendation.created."),
        ("FR07", "Khởi tạo thông báo", "Notification consumer tạo bản ghi thông báo kết quả học tập cho sinh viên vào notify_db dựa trên sự kiện quiz.completed."),
        ("FR08", "Tra cứu trạng thái tổng hợp", "Cung cấp GET /api/submissions/{submissionId} tổng hợp trạng thái qua API nội bộ của các System API (không đọc chéo DB), phản ánh đúng PROCESSING / COMPLETED / FAILED."),
        ("FR09", "Chống trùng & xử lý lỗi DLQ", "Kiểm tra eventId trong bảng processed_events tại mọi consumer; tự động thử lại tối đa 3 lần khi lỗi tạm thời và chuyển message lỗi không phục hồi sang Dead Letter Queue."),
        ("FR10", "Ghi log & truy vết xuyên suốt", "Lan truyền correlationId (từ X-Request-ID của Gateway) xuyên suốt HTTP Header, Event Header và nhật ký hệ thống của toàn bộ các dịch vụ.")
    ]
    for idx, (f_id, f_name, f_spec) in enumerate(fr_data, 1):
        row = t_fr.rows[idx]
        row.cells[0].width = Inches(0.8)
        row.cells[1].width = Inches(2.2)
        row.cells[2].width = Inches(3.5)
        row.cells[0].paragraphs[0].text = f_id
        row.cells[1].paragraphs[0].text = f_name
        row.cells[2].paragraphs[0].text = f_spec
        format_row(row, is_header=False, bg_color="FFFFFF" if idx % 2 == 1 else "F9FBFD")
        row.cells[0].paragraphs[0].runs[0].font.bold = True
        row.cells[1].paragraphs[0].runs[0].font.bold = True

    add_h2("2.4. Yêu cầu phi chức năng định lượng (NFR01–NFR07)")
    add_p("Bảng 2.3: Đặc tả Yêu cầu Phi chức năng định lượng (NFR01–NFR07)", bold=True, size=11, color=(16, 54, 94))
    
    t_nfr = doc.add_table(rows=8, cols=3)
    t_nfr.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_borders(t_nfr, "C0C0C0")
    
    nfr_headers = ["Mã", "Tiêu chí chất lượng", "Chỉ tiêu định lượng và phương án kiến trúc đáp ứng"]
    for i, h in enumerate(nfr_headers):
        t_nfr.rows[0].cells[i].paragraphs[0].text = h
    format_row(t_nfr.rows[0], is_header=True, bg_color="1F4E79")

    nfr_data = [
        ("NFR01", "Hiệu năng & Độ trễ", "API POST /api/submissions phản hồi HTTP 202 Accepted trong < 1 giây (mục tiêu < 100 ms ở môi trường cục bộ), không bị chặn bởi thời gian phân tích của mô-đun AI."),
        ("NFR02", "An toàn đồng thời (Concurrency)", "Khi 25 yêu cầu nộp bài gửi đồng thời trên hạn mức quota bằng 20, hệ thống chấp nhận chính xác 20 bài (202), từ chối 5 bài (409), quota cuối bằng 0 và không bao giờ âm."),
        ("NFR03", "Tính sẵn sàng & Tách rời lỗi", "Exchange, Queue và Message thiết lập durable; khi 1 consumer (như AI Assistant) tạm ngưng, quy trình nộp bài vẫn tiếp nhận bình thường và message chờ sẵn trong queue để xử lý bù."),
        ("NFR04", "Tính toàn vẹn dữ liệu", "Áp dụng Transaction, ràng buộc CHECK (remaining_attempts >= 0), UNIQUE(submission_id), PRIMARY KEY(event_id), Transactional Outbox và cơ chế hoàn quota khi Broker gặp sự cố."),
        ("NFR05", "Kiểm soát tải & Bảo mật biên", "API Gateway giới hạn tần suất 100 request/phút/IP (vượt ngưỡng trả HTTP 429); kiểm tra dữ liệu chặt phía server; tách toàn bộ thông tin nhạy cảm ra biến môi trường (.env)."),
        ("NFR06", "Khả năng quan sát & Bảo trì", "Mọi dịch vụ cung cấp endpoint kiểm tra sức khỏe GET /health; log chuẩn hóa có correlationId; thiết kế ranh giới API/Event contract rõ ràng giúp mở rộng độc lập."),
        ("NFR07", "Tối ưu chi phí triển khai", "Định hướng sử dụng 100% công nghệ mã nguồn mở (chi phí hạ tầng 0 VNĐ), sẵn sàng đóng gói container bằng Docker ở giai đoạn Case Study 03.")
    ]
    for idx, (n_id, n_name, n_spec) in enumerate(nfr_data, 1):
        row = t_nfr.rows[idx]
        row.cells[0].width = Inches(0.9)
        row.cells[1].width = Inches(2.3)
        row.cells[2].width = Inches(3.3)
        row.cells[0].paragraphs[0].text = n_id
        row.cells[1].paragraphs[0].text = n_name
        row.cells[2].paragraphs[0].text = n_spec
        format_row(row, is_header=False, bg_color="FFFFFF" if idx % 2 == 1 else "F9FBFD")
        row.cells[0].paragraphs[0].runs[0].font.bold = True
        row.cells[1].paragraphs[0].runs[0].font.bold = True

    # =========================================================================
    # CHƯƠNG 3
    # =========================================================================
    add_h1("CHƯƠNG 3. THIẾT KẾ KIẾN TRÚC TÍCH HỢP (INTEGRATION ARCHITECTURE DESIGN)")
    
    add_h2("3.1. Lựa chọn mô hình tích hợp và phân tầng API-led Connectivity")
    add_p("Nhằm giải quyết triệt để năm điểm nghẽn của kiến trúc Point-to-Point, Nhóm 13 thiết kế kiến trúc tích hợp kết hợp đồng bộ ba mẫu chuẩn hiện đại:")
    add_p("• Presentation & Functional Integration: Cung cấp điểm truy cập tập trung qua Global API Gateway cho mọi kênh người dùng; điều phối nghiệp vụ đa hệ thống dựa trên hợp đồng API rõ ràng thay vì kết nối chéo trực tiếp.\n• API-led Connectivity (3 tầng): Tổ chức hệ thống API thành ba tầng trách nhiệm riêng biệt (Experience, Process, System) giúp bóc tách giao diện khỏi cấu trúc dữ liệu lõi của LMS.\n• Event-Driven Architecture (EDA): Ứng dụng RabbitMQ làm xương sống truyền phát sự kiện học tập theo cơ chế Publish/Subscribe, bảo đảm bóc tách trạng thái hoạt động (loose coupling) giữa luồng nộp bài và các tác vụ hậu cần AI/Progress/Notification.")

    add_h2("3.2. Kiến trúc tổng thể hệ thống tích hợp (4 tầng Polyglot Microservices)")
    add_p("Kiến trúc mục tiêu của hệ thống được tổ chức nhất quán thành 4 tầng chức năng tách biệt, thể hiện rõ mối quan hệ giữa kênh tương tác, cửa ngõ bảo vệ, tầng điều phối sự kiện và các hệ thống lõi sở hữu dữ liệu riêng:")
    add_p("• Tầng 1 — Kênh tương tác (Channel / Presentation Layer): Bao gồm 3 kênh người dùng: Web Application (giao diện học tập SPA Modern SaaS), Mobile Application và AI Chat Interface. Mọi kênh tương tác đều gửi yêu cầu qua giao thức HTTPS/REST JSON tới địa chỉ tập trung duy nhất của Global API Gateway.")
    add_p("• Tầng 2 — Cửa ngõ tích hợp và Trải nghiệm (API Gateway & Experience Layer): Sử dụng Nginx Reverse Proxy (đóng gói Docker) làm cổng biên duy nhất. Gateway đảm nhiệm các chính sách biên: định tuyến tập trung (Central Routing), giới hạn tần suất truy cập Rate Limiting ở mức 100 request/phút/IP (vượt ngưỡng trả HTTP 429 Too Many Requests), kiểm tra dữ liệu đầu vào và tự động sinh/chuyển tiếp mã định danh truy vết duy nhất X-Request-ID xuyên suốt chuỗi dịch vụ.")
    add_p("• Tầng 3 — Điều phối quy trình và Event Broker (Process & EDA Layer):\n  + Assessment Process API (hiện thực bằng PHP 8.2 Core): Điều phối quy trình nộp bài kiểm tra; thực hiện kiểm tra giữ Quota đồng bộ sang Course System API, chấm điểm tin cậy phía server, ghi nhận kết quả vào bảng submissions và lưu sự kiện vào outbox_events trong cùng một Database Transaction.\n  + RabbitMQ Event Broker (3.13+): Đóng vai trò xương sống truyền thông bất đồng bộ; sử dụng Topic Exchange lms.events với cơ chế Publisher Confirm để tiếp nhận sự kiện quiz.completed từ Assessment Process API và phân phối tới 4 Durable Queues độc lập, đồng thời định tuyến message lỗi sang Dead Letter Exchange lms.dlx.")
    add_p("• Tầng 4 — Hệ thống lõi và Cơ sở dữ liệu (System & Infrastructure Layer):\n  Triển khai theo mô hình Kiến trúc Tích hợp Đa ngôn ngữ (Polyglot Microservices):\n  + Course / LMS System API (PHP 8.2): Quản lý khóa học và thực thi trừ Quota nguyên tử (Atomic Conditional Update).\n  + Learning Progress System API (PHP 8.2): Consumer cập nhật lịch sử và tiến độ học tập.\n  + AI Learning Assistant API (Python 3.11 + FastAPI): Chuyên biệt hóa xử lý AI, phân tích lỗ hổng kiến thức, lập kế hoạch ôn tập và tích hợp Vector Store (ChromaDB) + Gemini LLM phục vụ AI Chat.\n  + Notification System API (PHP 8.2): Consumer tạo bản ghi thông báo kết quả cho sinh viên.\n  + Database per Service: Tách biệt thành 5 cơ sở dữ liệu logic độc lập (course_db, assessment_db, progress_db, ai_db, notify_db), bảo đảm phân tách ranh giới sở hữu dữ liệu tuyệt đối giữa các dịch vụ.")

    add_callout(
        "Mô hình Polyglot Microservices (PHP 8.2 Core + Python 3.11 FastAPI AI) là giải pháp tối ưu cho đề tài: kết hợp tốc độ xử lý giao dịch nguyên tử, ổn định của PHP PDO trong quản lý Quota/Chấm thi với sức mạnh xử lý ngôn ngữ tự nhiên, nhúng vector RAG của Python FastAPI. Cả hai giao tiếp phi ghép nối qua chuẩn REST API và Message Broker RabbitMQ.",
        title="ĐIỂM SÁNG KIẾN TRÚC:"
    )

    add_h2("3.3. Thiết kế luồng dữ liệu đồng bộ, bất đồng bộ và sơ đồ tuần tự")
    add_p("Thiết kế tách bạch rạch ròi hai phương thức truyền thông dựa trên yêu cầu về độ trễ phản hồi và tính nhất quán dữ liệu:")
    add_p("• Luồng dữ liệu đồng bộ (Synchronous — HTTP/REST): Áp dụng cho các nghiệp vụ cần phản hồi tức thời và đảm bảo nhất quán mạnh (Strong Consistency): tra cứu khóa học và lượt làm bài (GET /api/courses/{courseId}), truy vấn hỏi đáp từ kênh AI Chat, và bước kiểm tra/giữ quota nguyên tử (POST /quota/reserve) khi nộp bài. Các lời gọi đồng bộ bắt buộc có timeout (5 giây) và xử lý lỗi rõ ràng.")
    add_p("• Luồng dữ liệu bất đồng bộ (Asynchronous — AMQP/RabbitMQ): Áp dụng cho toàn bộ chuỗi xử lý sau khi bài nộp được xác nhận hợp lệ: xác nhận trừ quota tại Course System, ghi nhận tiến độ tại Learning Progress, phân tích điểm mạnh/yếu và sinh lộ trình tại AI Assistant, đồng thời tạo thông báo tại Notification. Ngay khi RabbitMQ xác nhận nhận sự kiện (Publisher Confirm), Assessment Process API trả về HTTP 202 Accepted cho client để giải phóng kết nối, sau đó 4 consumer xử lý song song theo cơ chế nhất quán cuối cùng (Eventual Consistency).")

    add_h2("3.4. Ma trận tích hợp và giao thức kết nối giữa các phân hệ")
    add_p("Bảng 3.2: Ma trận tích hợp tổng thể giữa các phân hệ (Integration Matrix)", bold=True, size=11, color=(16, 54, 94))
    
    t_mat = doc.add_table(rows=10, cols=6)
    t_mat.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_borders(t_mat, "C0C0C0")
    
    mat_headers = ["STT", "Thành phần nguồn", "Thành phần đích", "Giao thức", "Kiểu xử lý", "Dữ liệu / Sự kiện trao đổi"]
    for i, h in enumerate(mat_headers):
        t_mat.rows[0].cells[i].paragraphs[0].text = h
    format_row(t_mat.rows[0], is_header=True, bg_color="1F4E79")

    mat_data = [
        ("1", "Web / Mobile / AI Chat", "Global API Gateway", "HTTPS / REST", "Đồng bộ", "Request tra cứu khóa học, nộp bài, xem trạng thái, hỏi đáp AI."),
        ("2", "API Gateway", "Course System API", "HTTP / REST", "Đồng bộ", "GET /api/courses/{courseId} — lấy thông tin khóa học & quota."),
        ("3", "API Gateway", "Assessment Process", "HTTP / REST", "Đồng bộ", "POST /api/submissions (trả 202) & GET /api/submissions/{id}."),
        ("4", "Assessment Process", "Course System API", "HTTP / REST", "Đồng bộ", "POST /quota/reserve (giữ quota nguyên tử) & POST /quota/release (hoàn quota)."),
        ("5", "Assessment Process", "RabbitMQ (lms.events)", "AMQP", "Bất đồng bộ", "Publish sự kiện quiz.completed và submission.failed kèm Publisher Confirm."),
        ("6", "RabbitMQ (lms.events)", "Course / Progress / AI / Notify", "AMQP", "Bất đồng bộ", "Fan-out quiz.completed tới 4 durable queues độc lập; lỗi > 3 lần đẩy sang lms.dlx."),
        ("7", "AI Assistant API", "RabbitMQ (lms.events)", "AMQP", "Bất đồng bộ", "Publish sự kiện ai.recommendation.created sau khi hoàn tất sinh lộ trình ôn tập."),
        ("8", "Assessment Process", "Course / Progress / AI / Notify", "HTTP / REST", "Đồng bộ", "Status Aggregator gọi GET nội bộ để tổng hợp trạng thái bài nộp (không đọc chéo DB)."),
        ("9", "AI Chat Experience", "AI Assistant API", "HTTP / REST", "Đồng bộ", "Truy vấn gợi ý lộ trình và hỏi đáp học tập theo ngữ cảnh khóa học.")
    ]
    for idx, row_vals in enumerate(mat_data, 1):
        row = t_mat.rows[idx]
        for c_idx, val in enumerate(row_vals):
            row.cells[c_idx].paragraphs[0].text = val
        format_row(row, is_header=False, bg_color="FFFFFF" if idx % 2 == 1 else "F9FBFD")

    # =========================================================================
    # CHƯƠNG 4
    # =========================================================================
    add_h1("CHƯƠNG 4. ĐẶC TẢ HỢP ĐỒNG API, EVENT SCHEMA VÀ MÔ HÌNH DỮ LIỆU")
    
    add_h2("4.1. Hợp đồng API (API Contract) và quy ước mã trạng thái HTTP")
    add_p("Mọi giao tiếp giữa Client và các dịch vụ phía sau tuân thủ chuẩn RESTful API với định dạng trao đổi JSON (UTF-8), định tuyến qua Global API Gateway theo danh mục hợp đồng sau:")
    
    add_p("Bảng 4.1: Đặc tả Hợp đồng API (API Contract) của toàn bộ 5 dịch vụ", bold=True, size=11, color=(16, 54, 94))
    t_api = doc.add_table(rows=11, cols=5)
    t_api.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_borders(t_api, "C0C0C0")
    
    api_headers = ["Service sở hữu", "Method", "Endpoint chuẩn hóa", "Chức năng nghiệp vụ", "Mã HTTP"]
    for i, h in enumerate(api_headers):
        t_api.rows[0].cells[i].paragraphs[0].text = h
    format_row(t_api.rows[0], is_header=True, bg_color="1F4E79")

    api_data = [
        ("Course System", "GET", "/api/courses/{courseId}?studentId=...", "Tra cứu thông tin khóa học & số lượt làm bài còn lại", "200, 404"),
        ("Course System (Nội bộ)", "POST", "/quota/reserve", "Giữ chỗ và trừ 1 lượt làm bài bằng Conditional Update", "200, 404, 409"),
        ("Course System (Nội bộ)", "POST", "/quota/release", "Hoàn trả lượt làm bài đã giữ khi quy trình phát sự kiện lỗi", "200, 400"),
        ("Assessment Process", "POST", "/api/submissions", "Tiếp nhận bài nộp, chấm điểm server, lưu outbox, phát event", "202, 400, 404, 409, 503"),
        ("Assessment Process", "GET", "/api/submissions/{submissionId}", "Tra cứu trạng thái tổng hợp bài nộp từ 4 phân hệ", "200, 404"),
        ("Learning Progress", "GET", "/api/progress/{studentId}", "Tra cứu lịch sử hoàn thành và tiến độ học tập", "200, 404"),
        ("AI Learning Assistant", "GET", "/api/ai/recommendations/{submissionId}", "Lấy kết quả phân tích điểm mạnh/yếu và lộ trình ôn tập AI", "200, 404"),
        ("AI Learning Assistant", "POST", "/api/ai/chat", "Gửi câu hỏi học thuật theo ngữ cảnh khóa học (AI Chat)", "200, 400, 429"),
        ("Notification System", "GET", "/api/notifications/{studentId}", "Tra cứu danh sách thông báo kết quả của sinh viên", "200"),
        ("Toàn bộ 5 Service", "GET", "/api/{service}/health", "Kiểm tra tình trạng sẵn sàng của từng dịch vụ (Health Check)", "200")
    ]
    for idx, row_vals in enumerate(api_data, 1):
        row = t_api.rows[idx]
        for c_idx, val in enumerate(row_vals):
            row.cells[c_idx].paragraphs[0].text = val
        format_row(row, is_header=False, bg_color="FFFFFF" if idx % 2 == 1 else "F9FBFD")

    add_p("\nMẫu 4.1: Đặc tả JSON Request/Response cho API tiếp nhận bài nộp (POST /api/submissions)", bold=True, size=11, color=(16, 54, 94))
    sample_sub_json = """// 1. Request nộp bài kiểm tra: POST /api/submissions
// Headers: Content-Type: application/json | Idempotency-Key: <client-unique-key>
{
  "studentId": 2,
  "courseId": "CS102",
  "quizId": 1,
  "answers": [
    { "questionId": 1, "answer": "B" },
    { "questionId": 2, "answer": "A" },
    { "questionId": 3, "answer": "C" }
  ]
}

// 2. Response tiếp nhận tức thì: HTTP 202 Accepted (< 100ms)
{
  "submissionId": "SUB-20261124-10001",
  "status": "PROCESSING",
  "score": 10.0,
  "correlationId": "2afe7827-24cb-4c88-b03f-ef4882ea66a2",
  "message": "Bài nộp đã được tiếp nhận để xử lý bất đồng bộ qua RabbitMQ."
}

// 3. Response lỗi hết lượt làm bài: HTTP 409 Conflict
{
  "error": {
    "code": "ATTEMPTS_EXCEEDED",
    "courseId": "CS102",
    "message": "Sinh viên không còn lượt làm bài hợp lệ cho học phần này."
  }
}"""
    add_code_block(sample_sub_json)

    add_p("Mẫu 4.2: Đặc tả JSON phản hồi tổng hợp từ Status Aggregator (GET /api/submissions/{id})", bold=True, size=11, color=(16, 54, 94))
    sample_agg_json = """// Response tra cứu trạng thái tổng hợp: GET /api/submissions/{submissionId} (HTTP 200 OK)
{
  "submissionId": "SUB-20261124-10001",
  "studentId": 2,
  "courseId": "CS102",
  "quizId": 1,
  "score": 10.0,
  "status": "COMPLETED",
  "correlationId": "2afe7827-24cb-4c88-b03f-ef4882ea66a2",
  "details": {
    "courseQuota": { "status": "CONFIRMED" },
    "progress": { "recorded": true, "completedAt": "2026-11-24T21:15:02.310+07:00" },
    "aiRecommendation": {
      "strengths": "Nắm vững lý thuyết Cây nhị phân và Cây cân bằng AVL",
      "weakTopics": ["Transactional Outbox", "Dead Letter Queue"],
      "studyPlan": "Thực hành lập trình xoay cây AVL và kiểm thử cơ chế phục hồi lỗi RabbitMQ."
    },
    "notification": {
      "status": "SENT",
      "title": "Kết quả bài kiểm tra CS102: 10.0/10"
    }
  }
}"""
    add_code_block(sample_agg_json)

    add_h2("4.2. Thiết kế kiến trúc sự kiện (RabbitMQ Topology) và Event Schema")
    add_p("Kế thừa mô hình kiến trúc sự kiện, bản thiết kế Case Study 02 chuẩn hóa kiến trúc định tuyến trên RabbitMQ gồm Topic Exchange chính, Dead Letter Exchange cho lỗi và 3 Event Schema cốt lõi phục vụ luồng đánh giá – cá nhân hóa:")
    
    add_p("Bảng 4.3: Thiết kế RabbitMQ Topology (Exchange, Routing Key, Durable Queues & DLQ)", bold=True, size=11, color=(16, 54, 94))
    t_rmq = doc.add_table(rows=8, cols=4)
    t_rmq.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_borders(t_rmq, "C0C0C0")
    
    rmq_headers = ["Thành phần RabbitMQ", "Tên định danh", "Loại / Cấu hình", "Vai trò định tuyến và xử lý"]
    for i, h in enumerate(rmq_headers):
        t_rmq.rows[0].cells[i].paragraphs[0].text = h
    format_row(t_rmq.rows[0], is_header=True, bg_color="1F4E79")

    rmq_data = [
        ("Main Exchange", "lms.events", "Topic, Durable", "Tiếp nhận sự kiện từ Publisher và phân phối theo routing key."),
        ("Dead Letter Exchange", "lms.dlx", "Direct, Durable", "Tiếp nhận message thất bại sau khi vượt quá 3 lần retry để lưu vào DLQ."),
        ("Queue Course", "course.quiz-completed (+ .dlq)", "Durable, DLX=lms.dlx", "Bind key quiz.completed — xác nhận trạng thái giữ quota từ RESERVED → CONFIRMED."),
        ("Queue Progress", "progress.quiz-completed (+ .dlq)", "Durable, DLX=lms.dlx", "Bind key quiz.completed — cập nhật lịch sử và tiến độ học tập sinh viên."),
        ("Queue AI Assistant", "ai.quiz-completed (+ .dlq)", "Durable, DLX=lms.dlx", "Bind key quiz.completed — phân tích bài làm và đề xuất lộ trình ôn tập AI."),
        ("Queue Notification", "notify.quiz-completed (+ .dlq)", "Durable, DLX=lms.dlx", "Bind key quiz.completed — khởi tạo thông báo kết quả gửi tới sinh viên."),
        ("Queue Compensation", "course.submission-failed (+ .dlq)", "Durable, DLX=lms.dlx", "Bind key submission.failed — kích hoạt hoàn trả quota khi xảy ra lỗi nghiệp vụ/saga.")
    ]
    for idx, row_vals in enumerate(rmq_data, 1):
        row = t_rmq.rows[idx]
        for c_idx, val in enumerate(row_vals):
            row.cells[c_idx].paragraphs[0].text = val
        format_row(row, is_header=False, bg_color="FFFFFF" if idx % 2 == 1 else "F9FBFD")

    add_h2("4.3. Thiết kế mô hình dữ liệu phân tách (Database per Service — 5 Database)")
    add_p("Nhằm xóa bỏ hoàn toàn điểm nghẽn truy vấn trực tiếp vào cơ sở dữ liệu lõi LMS, kiến trúc dữ liệu áp dụng mẫu Database per Service: phân tách toàn bộ dữ liệu thành 5 cơ sở dữ liệu logic độc lập tương ứng với 5 dịch vụ. Các dịch vụ không bao giờ đọc hoặc ghi chéo bảng trực tiếp mà chỉ liên kết dữ liệu qua khóa định danh logic (submission_id, student_id, course_id, event_id) thông qua hợp đồng API và sự kiện.")
    
    add_p("Bảng 4.4: Đặc tả chi tiết lược đồ bảng và ràng buộc dữ liệu cho 5 Database logic", bold=True, size=11, color=(16, 54, 94))
    t_dbs = doc.add_table(rows=12, cols=3)
    t_dbs.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_borders(t_dbs, "C0C0C0")
    
    dbs_headers = ["Database & Dịch vụ sở hữu", "Tên bảng", "Cấu trúc cột, Kiểu dữ liệu & Ràng buộc toàn vẹn"]
    for i, h in enumerate(dbs_headers):
        t_dbs.rows[0].cells[i].paragraphs[0].text = h
    format_row(t_dbs.rows[0], is_header=True, bg_color="1F4E79")

    dbs_data = [
        ("1. course_db (Course / LMS API)", "courses", "course_id VARCHAR(50) PK, title VARCHAR(255) NOT NULL, total_quizzes INT NOT NULL CHECK (total_quizzes > 0)."),
        ("1. course_db (Course / LMS API)", "course_quota", "course_id VARCHAR(50) NOT NULL, student_id INT NOT NULL, remaining_attempts INT NOT NULL CHECK (remaining_attempts >= 0); PRIMARY KEY (course_id, student_id)."),
        ("1. course_db (Course / LMS API)", "quota_reservations", "id INT AUTO_INCREMENT PK, submission_id VARCHAR(64) NOT NULL UNIQUE, course_id VARCHAR(50) NOT NULL, student_id INT NOT NULL, status VARCHAR(20) DEFAULT 'RESERVED' (RESERVED | CONFIRMED | RELEASED), created_at DATETIME DEFAULT CURRENT_TIMESTAMP."),
        ("1. course_db (Course / LMS API)", "processed_events", "event_id VARCHAR(64) PK, processed_at DATETIME DEFAULT CURRENT_TIMESTAMP."),
        ("2. assessment_db (Assessment Process API)", "submissions", "submission_id VARCHAR(64) PK, student_id INT NOT NULL, course_id VARCHAR(50) NOT NULL, quiz_id INT NOT NULL, answers JSON NOT NULL, score DECIMAL(4,2) NOT NULL, status VARCHAR(20) DEFAULT 'PROCESSING', correlation_id VARCHAR(64) NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP."),
        ("2. assessment_db (Assessment Process API)", "outbox_events", "id INT AUTO_INCREMENT PK, event_id VARCHAR(64) NOT NULL UNIQUE, event_type VARCHAR(50) NOT NULL, payload JSON NOT NULL, status VARCHAR(20) DEFAULT 'PENDING' (PENDING | PUBLISHED | FAILED), created_at DATETIME DEFAULT CURRENT_TIMESTAMP."),
        ("2. assessment_db (Assessment Process API)", "processed_events", "event_id VARCHAR(64) PK, processed_at DATETIME DEFAULT CURRENT_TIMESTAMP."),
        ("3. progress_db (Learning Progress API)", "learning_progress", "id INT AUTO_INCREMENT PK, submission_id VARCHAR(64) NOT NULL UNIQUE, student_id INT NOT NULL, course_id VARCHAR(50) NOT NULL, quiz_id INT NOT NULL, score DECIMAL(4,2) NOT NULL, completed_at DATETIME DEFAULT CURRENT_TIMESTAMP."),
        ("4. ai_db (AI Assistant API)", "ai_recommendations", "id INT AUTO_INCREMENT PK, submission_id VARCHAR(64) NOT NULL UNIQUE, student_id INT NOT NULL, course_id VARCHAR(50) NOT NULL, score DECIMAL(4,2) NOT NULL, strengths TEXT NOT NULL, weak_topics JSON NOT NULL, study_plan TEXT NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP."),
        ("5. notify_db (Notification API)", "notifications", "id INT AUTO_INCREMENT PK, submission_id VARCHAR(64) NOT NULL UNIQUE, student_id INT NOT NULL, title VARCHAR(255) NOT NULL, message TEXT NOT NULL, status VARCHAR(20) DEFAULT 'SENT', created_at DATETIME DEFAULT CURRENT_TIMESTAMP."),
        ("Cả 5 Database", "processed_events", "event_id VARCHAR(64) PK, processed_at DATETIME DEFAULT CURRENT_TIMESTAMP — Lớp bảo vệ Idempotency cấp cơ sở dữ liệu tại mọi consumer.")
    ]
    for idx, (db_owner, tbl_name, col_spec) in enumerate(dbs_data, 1):
        row = t_dbs.rows[idx]
        row.cells[0].width = Inches(2.1)
        row.cells[1].width = Inches(1.5)
        row.cells[2].width = Inches(2.9)
        row.cells[0].paragraphs[0].text = db_owner
        row.cells[1].paragraphs[0].text = tbl_name
        row.cells[2].paragraphs[0].text = col_spec
        format_row(row, is_header=False, bg_color="FFFFFF" if idx % 2 == 1 else "F9FBFD")
        row.cells[1].paragraphs[0].runs[0].font.bold = True

    add_p("\nMẫu 4.4: Lược đồ DDL SQL logic cho 5 Database (Bàn giao sang Case Study 03)", bold=True, size=11, color=(16, 54, 94))
    ddl_sql = """-- ==============================================================================
-- 1. course_db (Sở hữu bởi Course / LMS System API)
-- ==============================================================================
CREATE TABLE IF NOT EXISTS `courses` (
    `course_id`     VARCHAR(50) PRIMARY KEY,
    `title`         VARCHAR(255) NOT NULL,
    `total_quizzes` INT NOT NULL CHECK (`total_quizzes` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `course_quota` (
    `course_id`          VARCHAR(50) NOT NULL,
    `student_id`         INT NOT NULL,
    `remaining_attempts` INT NOT NULL CHECK (`remaining_attempts` >= 0),
    PRIMARY KEY (`course_id`, `student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quota_reservations` (
    `id`            INT AUTO_INCREMENT PRIMARY KEY,
    `submission_id` VARCHAR(64) NOT NULL UNIQUE,
    `course_id`     VARCHAR(50) NOT NULL,
    `student_id`    INT NOT NULL,
    `status`        VARCHAR(20) NOT NULL DEFAULT 'RESERVED', -- RESERVED | CONFIRMED | RELEASED
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `processed_events` (
    `event_id`     VARCHAR(64) PRIMARY KEY,
    `processed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- 2. assessment_db (Sở hữu bởi Assessment Process API)
-- ==============================================================================
CREATE TABLE IF NOT EXISTS `submissions` (
    `submission_id`  VARCHAR(64) PRIMARY KEY,
    `student_id`     INT NOT NULL,
    `course_id`      VARCHAR(50) NOT NULL,
    `quiz_id`        INT NOT NULL,
    `answers`        JSON NOT NULL,
    `score`          DECIMAL(4,2) NOT NULL,
    `status`         VARCHAR(20) NOT NULL DEFAULT 'PROCESSING', -- PROCESSING | COMPLETED | FAILED
    `correlation_id` VARCHAR(64) NOT NULL,
    `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `outbox_events` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `event_id`   VARCHAR(64) NOT NULL UNIQUE,
    `event_type` VARCHAR(50) NOT NULL,
    `payload`    JSON NOT NULL,
    `status`     VARCHAR(20) NOT NULL DEFAULT 'PENDING', -- PENDING | PUBLISHED | FAILED
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- 3. progress_db | 4. ai_db | 5. notify_db (Các bảng nghiệp vụ phân tán)
-- ==============================================================================
CREATE TABLE IF NOT EXISTS `learning_progress` (
    `id`            INT AUTO_INCREMENT PRIMARY KEY,
    `submission_id` VARCHAR(64) NOT NULL UNIQUE,
    `student_id`    INT NOT NULL,
    `course_id`     VARCHAR(50) NOT NULL,
    `quiz_id`       INT NOT NULL,
    `score`         DECIMAL(4,2) NOT NULL,
    `completed_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ai_recommendations` (
    `id`            INT AUTO_INCREMENT PRIMARY KEY,
    `submission_id` VARCHAR(64) NOT NULL UNIQUE,
    `student_id`    INT NOT NULL,
    `course_id`     VARCHAR(50) NOT NULL,
    `score`         DECIMAL(4,2) NOT NULL,
    `strengths`     TEXT NOT NULL,
    `weak_topics`   JSON NOT NULL,
    `study_plan`    TEXT NOT NULL,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notifications` (
    `id`            INT AUTO_INCREMENT PRIMARY KEY,
    `submission_id` VARCHAR(64) NOT NULL UNIQUE,
    `student_id`    INT NOT NULL,
    `title`         VARCHAR(255) NOT NULL,
    `message`       TEXT NOT NULL,
    `status`        VARCHAR(20) NOT NULL DEFAULT 'SENT',
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;"""
    add_code_block(ddl_sql)

    add_h2("4.4. Thiết kế cơ chế toàn vẹn dữ liệu, chịu lỗi và nhất quán cuối cùng")
    add_p("a) Kiểm soát quota đồng thời bằng Atomic Conditional Update:", bold=True)
    add_p("Thay vì đọc giá trị remaining_attempts lên bộ nhớ ứng dụng rồi mới gửi lệnh cập nhật (dễ bị Race Condition khi 2 request cùng đọc giá trị 1 và cùng trừ thành 0 dẫn đến vượt quota), thiết kế bắt buộc thực thi câu lệnh cập nhật nguyên tử có điều kiện ngay tại tầng cơ sở dữ liệu:")
    
    atomic_sql = """UPDATE course_quota
SET remaining_attempts = remaining_attempts - 1
WHERE course_id = :courseId 
  AND student_id = :studentId 
  AND remaining_attempts >= 1;"""
    add_code_block(atomic_sql)
    
    add_p("Cơ chế kiểm soát an toàn:\n• Sau khi thực thi lệnh UPDATE, ứng dụng kiểm tra thuộc tính rowCount() (số dòng bị tác động).\n• Nếu rowCount() === 1: Lượt làm bài đã được trừ thành công và nguyên tử; quy trình tiếp tục ghi nhận quota_reservations với trạng thái RESERVED.\n• Nếu rowCount() === 0: Chứng tỏ số lượt còn lại đã bằng 0 (hoặc điều kiện không thỏa mãn); hệ thống chặn ngay lập tức và trả về mã lỗi HTTP 409 Conflict kèm mã lỗi nghiệp vụ ATTEMPTS_EXCEEDED.\n• Ràng buộc toàn vẹn CHECK (remaining_attempts >= 0) kết hợp khóa mức dòng (Row-level Lock) của hệ quản trị cơ sở dữ liệu bảo đảm số lượt không bao giờ âm kể cả dưới áp lực kiểm thử đồng thời cao (Kịch bản TC08: 25 request gửi đồng thời trên hạn mức 20 quota).")

    add_p("b) Transactional Outbox và Cơ chế bù trừ khi Broker gián đoạn:", bold=True)
    add_p("Để tránh tình trạng cơ sở dữ liệu đã lưu bài nộp nhưng sự kiện chưa được gửi sang RabbitMQ (dual-write problem), Assessment Process API ghi bảng submissions và outbox_events trong cùng một transaction. Khi phát sự kiện quiz.completed, Publisher sử dụng Publisher Confirm để nhận xác nhận từ RabbitMQ trước khi cập nhật trạng thái PUBLISHED và trả HTTP 202. Nếu Broker ngắt kết nối, quy trình lập tức đánh dấu bài nộp FAILED, gọi POST /quota/release để hoàn lại lượt làm bài và trả HTTP 503.")

    add_p("c) Bảo đảm Idempotency tại mọi Consumer:", bold=True)
    add_p("Trong mô hình giao nhận ít nhất một lần (at-least-once delivery), mỗi consumer kiểm tra trùng lặp bằng cách chèn eventId vào bảng processed_events trong cùng transaction với cập nhật nghiệp vụ, kết hợp ràng buộc UNIQUE(submission_id) làm lớp bảo vệ thứ hai. Consumer chỉ gửi tín hiệu ACK tới RabbitMQ sau khi transaction cơ sở dữ liệu đã commit thành công.")

    # =========================================================================
    # CHƯƠNG 5
    # =========================================================================
    add_h1("CHƯƠNG 5. THIẾT KẾ TÍCH HỢP AI VÀ ĐỊNH HƯỚNG TRIỂN KHAI CASE STUDY 03–04")
    
    add_h2("5.1. Thiết kế chức năng AI Learning Assistant hướng đến sinh viên")
    add_p("AI Learning Assistant được thiết kế thành một microservice tích hợp độc lập (Python FastAPI), tiếp nhận dữ liệu học tập thụ động qua sự kiện bất đồng bộ RabbitMQ để tránh gây tải lên cơ sở dữ liệu LMS:")
    add_p("• Phân tích kết quả bài kiểm tra: Tiếp nhận điểm số (score), danh sách câu sai (wrongQuestions) và mã khóa học từ sự kiện quiz.completed. Sinh nhận xét điểm mạnh (strengths) và danh sách chủ đề kiến thức còn hổng (weakTopics).\n• Đề xuất lộ trình ôn tập cá nhân hóa: Dựa trên weakTopics và lịch sử tiến độ, sinh kế hoạch ôn tập theo ưu tiên (studyPlan) gồm tài liệu và bài luyện tập tương ứng.\n• Hỏi đáp học tập (AI Chat): Tiếp nhận câu hỏi học thuật từ sinh viên qua AI Chat Experience API, đối chiếu tài liệu giáo trình qua cơ chế RAG (Retrieval-Augmented Generation) và sinh câu trả lời kèm trích dẫn số trang chính xác.")

    add_h2("5.2. Đề xuất Stack công nghệ Polyglot Microservices (0 VNĐ) và Lộ trình Case Study 03–04")
    add_p("Bảng 5.3: Đề xuất Stack công nghệ mã nguồn mở (0 VNĐ) cho giai đoạn triển khai Case Study 03–04", bold=True, size=11, color=(16, 54, 94))
    
    t_stack = doc.add_table(rows=8, cols=3)
    t_stack.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_borders(t_stack, "C0C0C0")
    
    stk_headers = ["Tầng kiến trúc", "Công nghệ mã nguồn mở đề xuất", "Lý do lựa chọn cho giai đoạn triển khai Case Study 03–04"]
    for i, h in enumerate(stk_headers):
        t_stack.rows[0].cells[i].paragraphs[0].text = h
    format_row(t_stack.rows[0], is_header=True, bg_color="1F4E79")

    stk_data = [
        ("Containerization", "Docker & Docker Compose", "Đóng gói toàn bộ hệ sinh thái dịch vụ thành mạng lưới container nội bộ (lms-network), triển khai 1 lệnh duy nhất trên máy cá nhân."),
        ("Global API Gateway", "Nginx (Alpine Image)", "Reverse Proxy hiệu năng cao, làm cổng biên duy nhất, áp dụng Rate Limiting 100 req/phút/IP và lan truyền header X-Request-ID."),
        ("Message Broker (EDA)", "RabbitMQ 3 (Management Plugin)", "Quản lý Topic Exchange lms.events, Dead Letter Exchange lms.dlx, đảm bảo bền vững (Durable Queues) và cung cấp giao diện giám sát trực quan cổng 15672."),
        ("Core LMS & Assessment (Process & System API)", "PHP 8.2 (Pure MVC + PDO)", "Xử lý nghiệp vụ lõi khóa học, chấm thi server-side tin cậy, trừ quota nguyên tử và quản lý Transactional Outbox."),
        ("AI Learning Assistant API", "Python 3.11 + FastAPI", "Chuyên biệt hóa xử lý AI: phân tích câu sai, lập kế hoạch ôn tập, tích hợp Vector Store (ChromaDB Persistent) và Gemini LLM."),
        ("Cơ sở dữ liệu (Database per Service)", "MySQL 8.0 / MariaDB 10.4+", "Hỗ trợ Transaction ACID nghiêm ngặt, Row-level lock cho Atomic Quota, phân tách độc lập 5 cơ sở dữ liệu logic (course_db, assessment_db, progress_db, ai_db, notify_db)."),
        ("Kiểm thử tích hợp", "PHP Automated Test Suite + Postman / curl", "Thực thi tự động 8 kịch bản kiểm thử chấp nhận (TC01–TC08), kiểm chứng tải đồng thời và khả năng chịu lỗi khi Broker gặp sự cố.")
    ]
    for idx, (stk_layer, stk_tech, stk_reason) in enumerate(stk_data, 1):
        row = t_stack.rows[idx]
        row.cells[0].width = Inches(1.8)
        row.cells[1].width = Inches(2.1)
        row.cells[2].width = Inches(2.6)
        row.cells[0].paragraphs[0].text = stk_layer
        row.cells[1].paragraphs[0].text = stk_tech
        row.cells[2].paragraphs[0].text = stk_reason
        format_row(row, is_header=False, bg_color="FFFFFF" if idx % 2 == 1 else "F9FBFD")
        row.cells[0].paragraphs[0].runs[0].font.bold = True
        row.cells[1].paragraphs[0].runs[0].font.bold = True

    add_p("\nBảng 5.4: Lộ trình bàn giao từ Thiết kế (CS02) sang Triển khai (CS03) và Giám sát (CS04)", bold=True, size=11, color=(16, 54, 94))
    t_road = doc.add_table(rows=4, cols=3)
    t_road.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_borders(t_road, "C0C0C0")
    
    rd_headers = ["Giai đoạn", "Trọng tâm thực hiện kế thừa từ thiết kế Case Study 02", "Sản phẩm đầu ra dự kiến"]
    for i, h in enumerate(rd_headers):
        t_road.rows[0].cells[i].paragraphs[0].text = h
    format_row(t_road.rows[0], is_header=True, bg_color="1F4E79")

    rd_data = [
        ("Case Study 02 (Hiện tại)", "• Hoàn thiện toàn bộ Báo cáo Phân tích Yêu cầu & Thiết kế Kiến trúc Tích hợp (4 tầng).\n• Chuẩn hóa API Contract, Event Schema và lược đồ 5 Database logic.\n• Bổ sung bảng Quota, Outbox, ProcessedEvents và logic HTTP 202 Accepted vào mã nguồn kiểm thử.", "Báo cáo Case Study 02 hoàn chỉnh + Mã nguồn khung sẵn sàng cho containerization."),
        ("Case Study 03 (Triển khai & Containerization)", "• Xây dựng file docker-compose.yml tích hợp: Nginx Gateway, RabbitMQ Broker, MySQL DB, PHP Core Service và Python FastAPI Service.\n• Viết các Worker chạy ngầm (Consumers) đọc message từ RabbitMQ có xử lý Idempotency và Dead Letter Queue (DLQ).\n• Chạy kiểm thử thông suốt quy trình nộp bài bất đồng bộ (TC01) và kịch bản chịu lỗi khi AI Consumer tạm ngưng (TC05).", "Bộ mã nguồn đa dịch vụ + Docker Images + Docker Compose hoàn chỉnh + Video/Bằng chứng demo thông luồng."),
        ("Case Study 04 (Nâng cao & Monitoring Dashboard)", "• Hiện thực hóa kịch bản kiểm thử tải đồng thời cao (TC08: 25 request / 20 quota).\n• Xây dựng Dashboard giám sát (Monitoring Dashboard) trực quan hóa: số lượng thông điệp trong Queue, hàng đợi chết DLQ, số lượt quota còn lại theo thời gian thực và lịch sử xử lý AI.\n• Hoàn thiện báo cáo nghiệm thu tổng thể đồ án môn học SE 445.", "Ứng dụng Tích hợp Doanh nghiệp hoàn chỉnh + Monitoring Dashboard + Báo cáo nghiệm thu cuối kỳ.")
    ]
    for idx, (rd_stage, rd_focus, rd_out) in enumerate(rd_data, 1):
        row = t_road.rows[idx]
        row.cells[0].width = Inches(1.8)
        row.cells[1].width = Inches(2.7)
        row.cells[2].width = Inches(2.0)
        row.cells[0].paragraphs[0].text = rd_stage
        row.cells[1].paragraphs[0].text = rd_focus
        row.cells[2].paragraphs[0].text = rd_out
        format_row(row, is_header=False, bg_color="FFFFFF" if idx % 2 == 1 else "F9FBFD")
        row.cells[0].paragraphs[0].runs[0].font.bold = True

    add_h2("5.3. Kịch bản kiểm thử chấp nhận dự kiến (Acceptance Test Scenarios)")
    add_p("Bảng 5.5: Bộ 8 kịch bản kiểm thử chấp nhận kiến trúc dự kiến cho giai đoạn Case Study 03–04", bold=True, size=11, color=(16, 54, 94))
    
    t_tc = doc.add_table(rows=9, cols=3)
    t_tc.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_borders(t_tc, "C0C0C0")
    
    tc_headers = ["Mã TC", "Kịch bản kiểm thử dự kiến", "Tiêu chí chấp nhận kiến trúc (Expected Outcome)"]
    for i, h in enumerate(tc_headers):
        t_tc.rows[0].cells[i].paragraphs[0].text = h
    format_row(t_tc.rows[0], is_header=True, bg_color="1F4E79")

    tc_data = [
        ("TC01", "Nộp bài thành công (End-to-End)", "POST /api/submissions trả 202 Accepted (< 1s); 4 consumer xử lý bất đồng bộ thành công; quota giảm 1; trạng thái tổng hợp chuyển COMPLETED."),
        ("TC02", "Từ chối khi hết lượt làm bài", "Khi remaining_attempts = 0, hệ thống trả HTTP 409 Conflict (ATTEMPTS_EXCEEDED), không lưu submission hợp lệ và không phát sự kiện quiz.completed."),
        ("TC03", "Kiểm tra dữ liệu đầu vào sai", "Request thiếu studentId hoặc mảng answers rỗng bị chặn ngay với HTTP 400 Bad Request, không gọi sang Course API."),
        ("TC04", "Khóa học không tồn tại", "Gửi bài nộp với courseId không hợp lệ trả HTTP 404 Not Found (COURSE_NOT_FOUND), không phát sinh sự kiện."),
        ("TC05", "AI Consumer tạm ngưng hoạt động", "Bài nộp mới vẫn nhận 202 Accepted; Progress & Notification xử lý bình thường; message của AI được giữ bền vững trong queue và xử lý bù khi AI chạy lại."),
        ("TC06", "Sự kiện bị gửi trùng (Idempotency)", "Phát lại cùng eventId nhiều lần bị consumer phát hiện qua processed_events và bỏ qua; không trừ quota, ghi tiến độ hay sinh gợi ý AI lần hai."),
        ("TC07", "Gián đoạn RabbitMQ Event Broker", "Hệ thống không báo 202 giả; đánh dấu bài nộp FAILED, kích hoạt hoàn trả quota đã giữ và trả HTTP 503 Service Unavailable."),
        ("TC08", "Đồng thời cao (25 request / 20 quota)", "Bắn đồng thời 25 yêu cầu nộp bài: đúng 20 yêu cầu nhận 202, 5 yêu cầu nhận 409, quota cuối cùng bằng 0 và tuyệt đối không âm.")
    ]
    for idx, (tc_code, tc_name, tc_exp) in enumerate(tc_data, 1):
        row = t_tc.rows[idx]
        row.cells[0].width = Inches(0.9)
        row.cells[1].width = Inches(2.4)
        row.cells[2].width = Inches(3.2)
        row.cells[0].paragraphs[0].text = tc_code
        row.cells[1].paragraphs[0].text = tc_name
        row.cells[2].paragraphs[0].text = tc_exp
        format_row(row, is_header=False, bg_color="FFFFFF" if idx % 2 == 1 else "F9FBFD")
        row.cells[0].paragraphs[0].runs[0].font.bold = True
        row.cells[1].paragraphs[0].runs[0].font.bold = True

    # =========================================================================
    # KẾT LUẬN & TÀI LIỆU THAM KHẢO
    # =========================================================================
    add_h1("KẾT LUẬN VÀ TÀI LIỆU THAM KHẢO")
    add_h2("Kết luận")
    add_p("Báo cáo Case Study 02 của Nhóm 13 đã hoàn thiện trọn vẹn hai sản phẩm cốt lõi theo yêu cầu học phần: Đặc tả Yêu cầu Hệ thống (Requirement Specification) và Thiết kế Kiến trúc Tích hợp (Architecture Design) cho đề tài “Xây dựng và tích hợp hệ thống trợ lý học tập thông minh ứng dụng AI hỗ trợ sinh viên”.")
    add_p("Thiết kế kế thừa mạch lạc bài toán và 3 kênh người dùng từ Case Study 01, đồng thời giải quyết tận gốc các điểm nghẽn của kiến trúc Point-to-Point thông qua mô hình 4 tầng kết hợp Global API Gateway, API-led Connectivity và Event-Driven Architecture. Toàn bộ hợp đồng API, RabbitMQ Topology, 3 Event Schema chuẩn hóa, mô hình 5 cơ sở dữ liệu độc lập (Database per Service) và bốn cơ chế bảo vệ toàn vẹn dữ liệu (Atomic Conditional Update, Transactional Outbox, Idempotency, Retry/DLQ) đã được đặc tả nhất quán. Tài liệu này là bản thiết kế kỹ thuật đầy đủ, sẵn sàng để nhóm tiến hành hiện thực hóa mã nguồn, đóng gói Docker container và demo vận hành ở giai đoạn Case Study 03.")

    add_h2("Tài liệu tham khảo")
    refs = [
        "[1] Chris Richardson, Microservices Patterns: With examples in Java (Database per Service, Transactional Outbox, Idempotent Consumer, Saga), Manning Publications.",
        "[2] MuleSoft Whitepaper — API-led Connectivity Architecture (Experience, Process, and System APIs).",
        "[3] RabbitMQ Official Documentation — AMQP 0-9-1 Model, Topic Exchanges, Publisher Confirms & Dead Letter Exchanges: https://www.rabbitmq.com/docs",
        "[4] Nginx Official Documentation — Reverse Proxy & Request Rate Limiting: https://nginx.org/en/docs/",
        "[5] MySQL 8.0 Reference Manual — Concurrency Control, Constraints, Row Locking & Transactions: https://dev.mysql.com/doc/",
        "[6] Nhóm 13 — SE 445 (10/2026), Báo cáo Case Study 01: Vòng đời Hệ thống Tích hợp — Đề tài Xây dựng và tích hợp hệ thống trợ lý học tập thông minh ứng dụng AI hỗ trợ sinh viên, Trường Đại học Duy Tân."
    ]
    for r_item in refs:
        p = doc.add_paragraph()
        p.paragraph_format.line_spacing = 1.2
        p.paragraph_format.space_after = Pt(4)
        run = p.add_run(r_item)
        run.font.name = 'Times New Roman'
        run.font.size = Pt(10.5)

    # Save to both paths
    out_path_1 = "BaoCao_CaseStudy02_TichHopHeThong_Nhom13.docx"
    out_path_2 = os.path.join("docs", "BaoCao_CaseStudy02_TichHopHeThong_Nhom13.docx")
    
    doc.save(out_path_1)
    doc.save(out_path_2)
    print(f"Successfully generated Word document:\n1. {out_path_1}\n2. {out_path_2}")

if __name__ == "__main__":
    create_document()
