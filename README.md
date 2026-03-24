# PR/PO System - วิธีการใช้งาน

## 📋 ขั้นตอนการติดตั้งและตั้งค่า

### 1. สร้างฐานข้อมูล
```bash
# ใช้ phpMyAdmin หรือ MySQL CLI
mysql -u root -p < database_setup.sql
```

### 2. Run Migration Script
```
เปิด http://localhost/PR_PO/migrate.php ในเบราว์เซอร์
```

### 3. ลง Composer Dependencies (ถ้าใช้ email/PDF)
```bash
cd PR_PO
composer require phpmailer/phpmailer dompdf/dompdf
```

### 4. เข้าสู่ระบบ
```
URL: http://localhost/PR_PO/
Email: user@example.com
Password: password123
```

---

## 👥 บทบาทของผู้ใช้

### **Roles:**
1. **User** - สามารถสร้าง PR และรอการอนุมัติ
2. **Manager** - อนุมัติ PR ชั้นแรก
3. **MD** - อนุมัติ PR ชั้นที่สอง

---

## 🔄 Workflow

```
👤 User สร้าง PR
    ↓
✅ Manager อนุมัติ
    ↓
✅ MD อนุมัติ
    ↓
📝 สร้าง PO (Purchase Order)
    ↓
📄 พิมพ์ PDF
```

---

## 🔐 ความปลอดภัย

### Security Features:
✅ SQL Injection Prevention (Prepared Statements)
✅ Password Hashing (bcrypt)
✅ XSS Protection (htmlspecialchars)
✅ CSRF Protection (tokens)
✅ Input Validation
✅ Authentication & Authorization

### Update Passwords:
```bash
# Generate hash
php -r "echo password_hash('newpassword', PASSWORD_BCRYPT);"

# Run migrate.php อีกครั้ง
php migrate.php
```

---

## 📁 โครงสร้างโฟลเดอร์

```
PR_PO/
├── index.php              # Entry point
├── migrate.php            # Database setup
├── SECURITY_FIXES.md      # รายการแก้ไขความปลอดภัย
├── README.md              # This file
├── config/
│   └── db.php             # Database connection
├── controllers/           # Business logic
│   ├── auth.php           # Login
│   ├── logout.php         # Logout
│   ├── request.php        # Create PR
│   ├── approval.php       # Approve/Reject
│   └── po.php             # Create PO
├── views/                 # User interface
│   ├── login.php          # Login page
│   ├── dashboard.php      # Main page
│   ├── request_form.php   # Create PR form
│   ├── request_list.php   # PR list
│   ├── request_detail.php # PR details
│   └── po_list.php        # PO list
├── models/                # Database models (empty)
├── mail/                  # Email service
│   └── mailer.php         # PHPMailer config
├── pdf/                   # PDF generation
│   └── generate_po.php    # Generate PO PDF
├── helpers.php            # Helper functions
└── database_setup.sql     # Database schema
```

---

## 🐛 Troubleshooting

### Database Connection Error
- ตรวจสอบ `config/db.php` - hostname, username, password, database name

### 404 Not Found
- ตั้งค่า virtual host ให้ถูกต้อง หรือใช้ http://localhost/PR_PO/

### Login ล้มเหลว
- รัน `migrate.php` อีกครั้ง
- ตรวจสอบ MySQL `users` table

### Composer Error
```bash
composer install
# หรือ
composer update
```

---

## 📧 Email Configuration (ถ้า)

แก้ไข `mail/mailer.php`:
```php
$mail->Host = 'smtp.gmail.com';  // Your SMTP server
$mail->Username = 'your@email.com';
$mail->Password = 'your_app_password';
```

---

## 📊 Database Tables

### users
```sql
id, name, email, password (hashed), role, created_at, updated_at
```

### requests
```sql
id, title, description, user_id, status, rejected_by, rejected_at, 
created_at, updated_at
```

### approvals
```sql
id, request_id, level, status, approved_by, approved_at, created_at
```

### purchase_orders
```sql
id, request_id, po_number, vendor_name, created_at, updated_at
```

---

## 📞 Support Features

- ✅ Password reset (not implemented yet)
- ✅ Email notifications (requires SMTP config)
- ✅ PDF export (requires Dompdf)
- ✅ Audit trail (via database timestamps)

---

## ⚡ Performance Tips

1. **Add Indexes**: ตรวจสอบ database indexes สำหรับ `email`, `request_id`
2. **Caching**: พิจารณาเพิ่ม Redis สำหรับ sessions
3. **Monitoring**: ติดตั้ง logging system

---

## 🚀 Production Deployment

- [ ] Enable HTTPS (SSL Certificate)
- [ ] Change default passwords
- [ ] Review .env file configurations
- [ ] Set up automated backups
- [ ] Configure error logging
- [ ] Set up monitoring & alerts

---

## 📝 License

Internal Use Only

