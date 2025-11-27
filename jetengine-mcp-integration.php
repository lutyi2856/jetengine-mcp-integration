<?php
/**
 * Plugin Name: JetEngine MCP Integration
 * Description: Интеграция JetEngine с Model Context Protocol (MCP) через WordPress Feature API
 * Version: 2.0.0
 * Author: AI Assistant
 * License: GPL v2 or later
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 8.0
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Определяем константы плагина
define('JETENGINE_MCP_VERSION', '2.0.0');
define('JETENGINE_MCP_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('JETENGINE_MCP_PLUGIN_URL', plugin_dir_url(__FILE__));
define('JETENGINE_MCP_PLUGIN_FILE', __FILE__);

// Автозагрузка классов
spl_autoload_register(function ($class) {
    // Проверяем префикс namespace
    $prefix = 'JetEngineMCP\\';
    $base_dir = JETENGINE_MCP_PLUGIN_DIR . 'includes/';
    
    // Проверяем, относится ли класс к нашему namespace
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    // Получаем относительное имя класса
    $relative_class = substr($class, $len);
    
    // Преобразуем имя класса в путь к файлу
    $file = $base_dir . 'class-' . strtolower(str_replace('_', '-', $relative_class)) . '.php';
    
    // Если файл существует, подключаем его
    if (file_exists($file)) {
        require $file;
    }
});

// Подключаем основной класс
require_once JETENGINE_MCP_PLUGIN_DIR . 'includes/class-main.php';

/**
 * Возвращает экземпляр основного класса плагина
 * 
 * @return JetEngineMCP\Main
 */
function jetengine_mcp() {
    return JetEngineMCP\Main::instance();
}

// Инициализируем плагин
jetengine_mcp();
