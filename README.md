# CK Report & Design

ระบบ Dashboard รายงานและวิเคราะห์ข้อมูลโรงพยาบาล เชื่อมต่อกับ HOSxP XE4 (PostgreSQL)

---

## ความต้องการของระบบ (Requirements)

| รายการ | เวอร์ชันที่รองรับ |
|--------|----------------|
| XAMPP | 8.2+ (PHP 8.1+) |
| PHP Extensions | `pdo_pgsql`, `curl`, `mbstring`, `gd` |
| ฐานข้อมูล | HOSxP XE4 (PostgreSQL 12+) |
| Browser | Chrome / Edge (แนะนำ) |
| OS | Windows 10/11 |

---

## วิธีติดตั้งบน PC ใหม่ในวง LAN โรงพยาบาล

### ขั้นตอนที่ 1 — ติดตั้ง XAMPP

1. ดาวน์โหลด XAMPP สำหรับ Windows จาก https://www.apachefriends.org
2. ติดตั้งที่ `C:\xampp` (ใช้ path นี้จะไม่มีปัญหาเรื่อง permission)
3. เปิด **XAMPP Control Panel** → กด **Start** ที่ **Apache**

### ขั้นตอนที่ 2 — เปิดใช้งาน PHP Extension pdo_pgsql

1. เปิด XAMPP Control Panel → คลิก **Config** ที่ Apache → เลือก **PHP (php.ini)**
2. ค้นหา `extension=pdo_pgsql` → ลบ `;` ข้างหน้าออก (uncomment)
3. ค้นหา `extension=pgsql` → ลบ `;` ข้างหน้าออก
4. บันทึก → **Restart Apache**

### ขั้นตอนที่ 3 — คัดลอกโปรเจค

**วิธี A — ดาวน์โหลดจาก GitHub:**
1. ไปที่ https://github.com/nuttapong39/CK-Report-Design
2. คลิก **Code → Download ZIP**
3. แตกไฟล์ ZIP ไปที่ `C:\xampp\htdocs\CK-Report_Design`

**วิธี B — คัดลอกจากเครื่อง Notebook:**
1. Copy folder `C:\xampp\htdocs\CK-Report_Design` ทั้งหมดจาก Notebook
2. วางที่ `C:\xampp\htdocs\CK-Report_Design` บน PC ใหม่
3. ข้ามไปขั้นตอนที่ 5 ได้เลย (vendor/ ติดมาแล้ว)

### ขั้นตอนที่ 4 — ติดตั้ง Composer Dependencies (vendor/)

> **หมายเหตุ:** vendor/ ไม่ได้อยู่ใน GitHub เพราะขนาดใหญ่ ~100MB
> เลือกวิธีใดวิธีหนึ่ง:

**วิธีที่ง่ายที่สุด:** Copy folder `vendor/` จากเครื่อง Notebook มาวางที่ `C:\xampp\htdocs\CK-Report_Design\vendor\`

**หรือใช้ Composer:**
```
1. ดาวน์โหลด Composer จาก https://getcomposer.org/Composer-Setup.exe
2. ติดตั้ง Composer
3. เปิด Command Prompt ที่ C:\xampp\htdocs\CK-Report_Design
4. รันคำสั่ง: composer install
```

### ขั้นตอนที่ 5 — ตั้งค่า Configuration

**5.1 ตั้งค่าฐานข้อมูล:**
1. Copy ไฟล์ `config/db.example.php` → เปลี่ยนชื่อเป็น `config/db.php`
2. แก้ไขค่าต่อไปนี้:
```php
'host'   => '192.168.x.x',  // IP ของ HOSxP DB Server
'dbname' => 'chk_hosxe',    // ชื่อ Database
'user'   => 'hos',          // Username
'pass'   => 'your_pass',    // Password
```

**5.2 ตั้งค่าแอปพลิเคชัน:**
1. Copy ไฟล์ `config/app.example.php` → เปลี่ยนชื่อเป็น `config/app.php`
2. แก้ไขชื่อโรงพยาบาล, Terminal Password, และ MOPH ALERT keys

### ขั้นตอนที่ 6 — ตั้งค่า IP และ Firewall (สำหรับให้เครื่องอื่นใน LAN เข้าถึงได้)

1. **ตรวจสอบ IP ของ PC:** เปิด Command Prompt → พิมพ์ `ipconfig` → จด IPv4 Address เช่น `192.168.1.xx`
2. **เปิด Firewall Port 80:**
   - เปิด Windows Defender Firewall → Advanced Settings
   - Inbound Rules → New Rule → Port → TCP 80 → Allow
   - หรือรันคำสั่งใน Command Prompt (Admin):
     ```
     netsh advfirewall firewall add rule name="XAMPP Apache" dir=in action=allow protocol=TCP localport=80
     ```
3. **แก้ไข httpd.conf ให้รับ connection จากเครื่องอื่น:**
   - XAMPP Control Panel → Config → httpd.conf
   - ค้นหา `Listen 80` → ตรวจสอบให้ถูกต้อง
   - ค้นหา `Require local` (ถ้ามี) → เปลี่ยนเป็น `Require all granted`
   - Restart Apache

### ขั้นตอนที่ 7 — อัปเดต site_url ใน Settings

1. เปิด `http://localhost/CK-Report_Design/pages/settings.php`
2. ไปที่ส่วน **MOPH ALERT** → แก้ไข **URL ฐานระบบ** เป็น IP ของ PC ใหม่:
   ```
   http://192.168.1.xx/CK-Report_Design
   ```
3. บันทึก

### ขั้นตอนที่ 8 — ทดสอบระบบ

- เปิด browser บน PC เดียวกัน: `http://localhost/CK-Report_Design`
- ทดสอบจากเครื่องอื่นใน LAN: `http://192.168.1.xx/CK-Report_Design`

---

## โครงสร้างโปรเจค

```
CK-Report_Design/
├── api/                    API endpoints (AJAX)
├── assets/                 CSS, JS, รูปภาพ, libraries
├── config/
│   ├── db.example.php      ตัวอย่างการตั้งค่าฐานข้อมูล
│   ├── app.example.php     ตัวอย่างการตั้งค่าแอป
│   ├── db.php              (สร้างจาก example — ไม่อยู่ใน git)
│   └── app.php             (สร้างจาก example — ไม่อยู่ใน git)
├── includes/               PHP shared functions & queries
├── pages/
│   ├── dashboard/          OPD, IPD, Drug, Income
│   ├── alerts/             เช็ค AuthenCode + MOPH ALERT
│   └── settings.php        ตั้งค่าระบบ
├── partials/               Header/Footer template
├── vendor/                 Composer packages (ไม่อยู่ใน git — copy จากเครื่องเดิม)
├── composer.json
└── README.md
```

---

## ปัญหาที่พบบ่อย

| ปัญหา | วิธีแก้ |
|-------|---------|
| หน้าขาว / 500 Error | ตรวจสอบว่าเปิด `pdo_pgsql` ใน php.ini แล้ว Restart Apache |
| เชื่อมต่อ DB ไม่ได้ | ตรวจสอบ IP, port, username, password ใน `config/db.php` |
| เครื่องอื่นเปิดไม่ได้ | เปิด Firewall port 80 และแก้ `Require all granted` ใน httpd.conf |
| รูปโลโก้ไม่แสดง | Upload โลโก้ใหม่ผ่าน Settings หรือ Copy `assets/img/logo.png` มาวาง |
| vendor/ หายไป | Copy folder `vendor/` จากเครื่องเดิม หรือรัน `composer install` |

---

## การแก้ไข httpd.conf (กรณีเครื่องอื่นใน LAN เข้าไม่ได้)

เปิดไฟล์ `C:\xampp\apache\conf\extra\httpd-xampp.conf` ค้นหาและแก้ไข:

```apache
# เปลี่ยนจาก:
Require local

# เป็น:
Require all granted
```

---

*CK Report & Design — โรงพยาบาลเชียงกลาง*
