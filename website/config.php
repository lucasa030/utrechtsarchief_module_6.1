<?php
// Pas deze gegevens aan voor jouw omgeving (XAMPP: gebruiker root, geen wachtwoord).
// Op een echte server: zet ze liever als omgevingsvariabelen en gebruik een eigen databasegebruiker.
// Docker (docker-compose.yml in jaar_2): host 'db', wachtwoord 'root'. XAMPP: host 'localhost', wachtwoord ''.
define('DB_HOST', getenv('DB_HOST') ?: 'db');
define('DB_NAME', getenv('DB_NAME') ?: 'utrechts_archief');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'root');
define('UPLOAD_DIR', __DIR__ . '/uploads');
define('UPLOAD_URL', 'uploads');
define('MAX_UPLOAD', 5 * 1024 * 1024);

// Foutmeldingen tonen? Handig tijdens het bouwen, maar op de echte server UIT (APP_DEBUG=0),
// anders kunnen bezoekers paden, bestandsnamen en databasefouten zien.
define('APP_DEBUG', getenv('APP_DEBUG') !== '0');
