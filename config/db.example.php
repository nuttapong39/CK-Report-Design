<?php
/**
 * Database Configuration — HOSxP XE4
 * คัดลอกไฟล์นี้เป็น db.php แล้วแก้ไขค่าให้ตรงกับเครื่อง Server
 */

return array (
  'driver'  => 'pgsql',           // ใช้ PostgreSQL (HOSxP XE4)
  'host'    => '192.168.x.x',     // IP ของ HOSxP Database Server
  'port'    => 5432,
  'dbname'  => 'chk_hosxe',       // ชื่อ Database HOSxP (ถามผู้ดูแล HOSxP)
  'user'    => 'hos',             // Username ฐานข้อมูล
  'pass'    => 'your_password',   // Password ฐานข้อมูล
  'charset' => 'UTF8',
);
