<?php
/**
 * includes/config_helper.php
 * Carrega as configurações da BD e disponibiliza a função cfg()
 * Incluir DEPOIS do db.php: require_once 'includes/config_helper.php';
 */

function cfg(string $chave, string $fallback = ''): string {
    static $cache = null;
    if ($cache === null) {
        try {
            $rows  = DB::fetchAll('SELECT chave, valor FROM configuracoes');
            $cache = array_column($rows, 'valor', 'chave');
        } catch (Exception $e) {
            $cache = [];
        }
    }
    return $cache[$chave] ?? $fallback;
}

function cfg_logo_url(): string {
    $path = cfg('logo_path');
    if ($path && file_exists(__DIR__ . '/../' . $path)) {
        return rtrim(APP_URL, '/') . '/' . ltrim($path, '/');
    }
    return ''; // sem logo definido
}
