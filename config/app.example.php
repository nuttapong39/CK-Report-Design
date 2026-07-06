<?php
/**
 * Application Configuration
 * คัดลอกไฟล์นี้เป็น app.php แล้วแก้ไขค่าให้เหมาะสมกับโรงพยาบาลของท่าน
 */

return array (
  'app_name'         => 'CK Report & Design',
  'hospital_name_th' => 'ชื่อโรงพยาบาล (ภาษาไทย)',
  'hospital_name_en' => 'Hospital Name (English)',
  'logo_path'        => 'assets/img/logo.png',
  'terminal_password' => 'changeme',   // เปลี่ยนเป็นรหัสผ่านที่ต้องการ
  'timezone'         => 'Asia/Bangkok',
  'auto_refresh'     => array (
    'enabled'  => true,
    'interval' => 300,            // วินาที (300 = 5 นาที)
  ),
  'mophalert'        => array (
    'site_url'   => 'http://192.168.x.x/CK-Report_Design',  // IP ของเครื่องที่ติดตั้ง
    'client_key' => '',           // Client Key จาก MOPH ALERT
    'secret_key' => '',           // Secret Key จาก MOPH ALERT
  ),
);
