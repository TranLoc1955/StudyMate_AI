# HƯỚNG DẪN CÀI ĐẶT VÀ TRIỂN KHAI HỆ THỐNG
## (SYSTEM INSTALLATION & DEPLOYMENT GUIDE)
### Dự án: StudyMate AI – *Your Personal Intelligent Learning Workspace*

---

## 1. Yêu cầu Hệ thống (System Prerequisites)

### 1.1 Phần cứng Tối thiểu
- **CPU:** 2 Cores (Khuyến nghị: 4 Cores để xử lý embedding vector).
- **RAM:** Tối thiểu 4 GB (Khuyến nghị: 8 GB để ChromaDB hoạt động tối ưu).
- **Ổ đĩa cứng:** 10 GB dung lượng trống (SSD).

### 1.2 Môi trường Phần mềm
- **PHP:** Phiên bản 8.1 trở lên với các extension: `pdo`, `pdo_mysql`, `curl`, `mbstring`, `fileinfo`, `zip`, `openssl`, `json`.
- **Cơ sở dữ liệu:** MySQL 8.0+ hoặc MariaDB 10.4+.
- **Python:** Phiên bản 3.11+ với trình quản lý gói `pip`.
- **Web Server:** Nginx hoặc Apache (hoặc PHP Built-in Server cho môi trường phát triển).

---

## 2. Các Bước Cài đặt Môi trường Phát triển (Local Development)

### Bước 1: Chuẩn bị Source Code và Thư mục
Đảm bảo bạn đang ở thư mục gốc của dự án:
```powershell
cd L:\SE445\WebStudy
```

Tạo các thư mục lưu trữ cần thiết (nếu chưa có):
```powershell
mkdir -p storage/documents
mkdir -p storage/logs
mkdir -p ai-service/chroma_data
```

### Bước 2: Thiết lập Cơ sở dữ liệu MySQL
1. Khởi động dịch vụ MySQL / MariaDB (ví dụ qua XAMPP Control Panel hoặc MySQL Service).
2. Tạo database mới:
   ```sql
   CREATE DATABASE studymate_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. Nạp cấu trúc bảng (Schema):
   ```powershell
   mysql -u root -p studymate_db < database/schema.sql
   ```
4. Nạp dữ liệu mẫu ban đầu (Seed Data):
   ```powershell
   mysql -u root -p studymate_db < database/seed.sql
   ```

### Bước 3: Cấu hình Biến môi trường
Sao chép file `.env.example` thành `.env` và điền các tham số:
```ini
APP_NAME="StudyMate AI"
APP_ENV=local
APP_DEBUG=true
APP_URL="http://127.0.0.1:8088"
APP_SECRET="studymate_super_secret_app_key_32bytes"

# MySQL Configuration
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=studymate_db
DB_USERNAME=root
DB_PASSWORD=

# Python AI Service
AI_SERVICE_URL="http://127.0.0.1:8000"
AI_INTERNAL_KEY="sm_internal_secure_token_987654321"

# Google Gemini API Key
GEMINI_API_KEY=""
```

### Bước 4: Cài đặt Thư viện Python cho AI Microservice
```powershell
L:\python311\Scripts\pip.exe install -r ai-service/requirements.txt
```

### Bước 5: Khởi chạy Python FastAPI Microservice
Mở một cửa sổ Terminal riêng và chạy:
```powershell
L:\python311\python.exe -m uvicorn main:app --app-dir ai-service --host 127.0.0.1 --port 8000
```
- Kiểm tra trạng thái: Truy cập `http://127.0.0.1:8000/internal/v1/health` trên trình duyệt.

### Bước 6: Khởi chạy PHP Backend & Frontend
Mở một cửa sổ Terminal thứ hai và chạy:
```powershell
php -S 127.0.0.1:8088 -t public
```

### Bước 7: Truy cập Ứng dụng
Mở trình duyệt Web tại địa chỉ: **`http://127.0.0.1:8088/`**

---

## 3. Hướng dẫn Triển khai trên Môi trường Thực tế (Production Deployment)

### 3.1 Mô hình Triển khai Đề xuất

```mermaid
flowchart TB
    Client["Trình duyệt Người dùng (HTTPS)"]
    Cloudflare["Cloudflare / CDN"]
    Nginx["Nginx Reverse Proxy (Port 80/443 SSL)"]
    PHP_FPM["PHP-FPM 8.1+ (Unix Socket)"]
    Uvicorn["Python FastAPI (Uvicorn Systemd Unit - 127.0.0.1:8000)"]
    MySQL_Server[("MySQL 8.0 Server")]
    Chroma_Disk[("ChromaDB Persistent Volume")]

    Client --> Cloudflare --> Nginx
    Nginx -->|/assets, /index.html, /api| PHP_FPM
    PHP_FPM --> MySQL_Server
    PHP_FPM -->|Internal Loopback| Uvicorn
    Uvicorn --> Chroma_Disk
```

### 3.2 Cấu hình Nginx Virtual Host (Mẫu)
```nginx
server {
    listen 80;
    server_name studymate.yourdomain.com;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name studymate.yourdomain.com;

    ssl_certificate /etc/letsencrypt/live/studymate.yourdomain.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/studymate.yourdomain.com/privkey.pem;

    root /var/www/studymate/public;
    index index.html index.php;

    client_max_body_size 25M;

    # Static Assets Caching
    location /assets/ {
        expires 30d;
        add_header Cache-Control "public, no-transform";
    }

    # API and Dynamic Routing
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # Block direct access to storage and sensitive files
    location ~ /\.(env|git) {
        deny all;
    }
}
```

### 3.3 Thiết lập Systemd Service cho Python FastAPI
Tạo file `/etc/systemd/system/studymate-ai.service`:
```ini
[Unit]
Description=StudyMate AI FastAPI Microservice
After=network.target

[Service]
User=www-data
Group=www-data
WorkingDirectory=/var/www/studymate/ai-service
Environment="PATH=/var/www/studymate/venv/bin"
ExecStart=/var/www/studymate/venv/bin/uvicorn main:app --host 127.0.0.1 --port 8000 --workers 2
Restart=always

[Install]
WantedBy=multi-user.target
```
Kích hoạt service:
```bash
sudo systemctl daemon-reload
sudo systemctl enable studymate-ai
sudo systemctl start studymate-ai
```

---

## 4. Quy trình Sao lưu và Phục hồi Dữ liệu (Backup & Disaster Recovery)

### 4.1 Lịch trình Sao lưu Khuyến nghị
- **MySQL Database:** Sao lưu hàng ngày vào 02:00 sáng.
- **Tệp tin Giáo trình (`storage/documents`):** Đồng bộ bản sao (rsync / S3) hàng ngày.
- **ChromaDB Vector Store (`ai-service/chroma_data`):** Sao lưu snapshot hàng tuần.

### 4.2 Lệnh Sao lưu (Backup Command)
```bash
# Backup MySQL
mysqldump -u studymate_user -p studymate_db > /backup/mysql/studymate_db_$(date +\%F).sql

# Backup Storage
tar -czvf /backup/files/storage_$(date +\%F).tar.gz /var/www/studymate/storage/documents

# Backup ChromaDB
tar -czvf /backup/chroma/chroma_$(date +\%F).tar.gz /var/www/studymate/ai-service/chroma_data
```

### 4.3 Phục hồi Dữ liệu (Restore Procedure)
```bash
# Phục hồi Database
mysql -u studymate_user -p studymate_db < /backup/mysql/studymate_db_2026-11-14.sql

# Phục hồi File Storage
tar -xzvf /backup/files/storage_2026-11-14.tar.gz -C /
```
