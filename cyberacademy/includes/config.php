<?php
// ============================================================
// SMAS CyberAcademy — Configuração
// Editar antes de instalar!
// ============================================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'cyberacademy');
define('DB_USER', 'root');        // alterar para utilizador MySQL
define('DB_PASS', '');            // alterar para password MySQL
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME',    'SMAS CyberAcademy');
define('APP_URL',     'http://localhost/cyberacademy'); // sem / no final
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('SESSION_TIMEOUT', 1800); // 30 minutos

// Fuso horário
date_default_timezone_set('Europe/Lisbon');

// Ligar erros em desenvolvimento (desativar em produção)
ini_set('display_errors', 0);
error_reporting(E_ALL);
