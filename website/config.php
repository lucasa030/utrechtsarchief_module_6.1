<?php
// Pas deze gegevens aan voor jouw omgeving (XAMPP: gebruiker root, geen wachtwoord).
// Op een echte server: zet ze liever als omgevingsvariabelen en gebruik een eigen databasegebruiker.
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'utrechts_archief');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('UPLOAD_DIR', __DIR__ . '/uploads');
define('UPLOAD_URL', 'uploads');
define('MAX_UPLOAD', 5 * 1024 * 1024);
