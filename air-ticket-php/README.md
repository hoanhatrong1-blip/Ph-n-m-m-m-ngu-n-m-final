

## Chức năng chính

- Trang chủ tìm chuyến bay theo điểm đi, điểm đến, ngày bay.
- Danh sách chuyến bay, giá vé, số ghế còn.
- Đặt vé với thông tin người đặt và tối đa 5 hành khách/lần đặt.
- Sinh mã đặt vé tự động, tra cứu vé bằng mã.
- Admin đăng nhập, quản lý chuyến bay, cập nhật trạng thái chuyến bay.
- Admin quản lý đơn đặt vé: `pending`, `paid`, `cancelled`.
- Khi hủy đơn, hệ thống tự cộng lại số ghế; khi khôi phục đơn hủy, hệ thống kiểm tra ghế còn.
- Bảo mật cơ bản: PDO prepared statements, `password_hash`, `password_verify`, CSRF token, escape HTML.

## Tài khoản admin mẫu

- Email: `admin@example.com`
- Mật khẩu: `admin123`

> Sau khi deploy thật, nên đổi mật khẩu admin ngay.

## Cấu trúc thư mục

```text
air-ticket-php/
├── app/
│   ├── auth.php
│   ├── config.php
│   ├── db.php
│   ├── helpers.php
│   └── layout.php
├── database/
│   └── schema.sql
└── public/
    ├── admin/
    ├── assets/
    ├── book.php
    ├── booking_success.php
    ├── index.php
    ├── my_booking.php
    └── search.php
```

## Chạy thử local

Yêu cầu: PHP 8.2+, MySQL/MariaDB.

```bash
mysql -u root -p < database/schema.sql
```

Sửa thông tin database trong `app/config.php` nếu cần:

```php
'name' => 'air_ticket',
'user' => 'root',
'pass' => '',
```

Chạy PHP built-in server:

```bash
cd public
php -S 127.0.0.1:8000
```

Mở trình duyệt: `http://127.0.0.1:8000`

## Triển khai lên VPS/IP thật bằng Apache

Ví dụ dùng Ubuntu Server, Apache, MySQL, PHP.

### 1. Cài web server và PHP

```bash
sudo apt update
sudo apt install -y apache2 mysql-server php php-mysql php-mbstring unzip
sudo systemctl enable --now apache2 mysql
```

### 2. Upload source lên server

Đặt project tại:

```bash
sudo mkdir -p /var/www/air-ticket-php
sudo chown -R $USER:$USER /var/www/air-ticket-php
```

Upload toàn bộ source vào `/var/www/air-ticket-php`.

### 3. Tạo database và user MySQL

Đăng nhập MySQL:

```bash
sudo mysql
```

Chạy các lệnh sau, nhớ đổi mật khẩu:

```sql
CREATE DATABASE IF NOT EXISTS air_ticket CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'air_user'@'localhost' IDENTIFIED BY 'CHANGE_STRONG_PASSWORD';
GRANT ALL PRIVILEGES ON air_ticket.* TO 'air_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

Import database:

```bash
mysql -u air_user -p air_ticket < /var/www/air-ticket-php/database/schema.sql
```

Sửa `/var/www/air-ticket-php/app/config.php`:

```php
'base_url' => 'http://YOUR_SERVER_IP',
'user' => 'air_user',
'pass' => 'CHANGE_STRONG_PASSWORD',
```

### 4. Cấu hình Apache dùng IP thật

Tạo file virtual host:

```bash
sudo nano /etc/apache2/sites-available/air-ticket-php.conf
```

Nội dung:

```apache
<VirtualHost *:80>
    ServerName YOUR_SERVER_IP
    DocumentRoot /var/www/air-ticket-php/public

    <Directory /var/www/air-ticket-php/public>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/air-ticket-error.log
    CustomLog ${APACHE_LOG_DIR}/air-ticket-access.log combined
</VirtualHost>
```

Kích hoạt site:

```bash
sudo a2ensite air-ticket-php.conf
sudo a2dissite 000-default.conf
sudo apache2ctl configtest
sudo systemctl reload apache2
```

Mở firewall HTTP:

```bash
sudo ufw allow 'Apache'
```

Truy cập:

```text
http://YOUR_SERVER_IP
```


