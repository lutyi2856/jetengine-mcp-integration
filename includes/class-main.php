<?php
/**
 * Основной класс плагина
 * 
 * @package JetEngineMCP
 */

namespace JetEngineMCP;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Main
 * Главный класс плагина, управляющий инициализацией и зависимостями
 */
class Main {
    
    /**
     * Singleton instance
     * @var Main|null
     */
    private static $instance = null;
    
    /**
     * Обработчик метаполей
     * @var Meta_Handler|null
     */
    public $meta_handler = null;
    
    /**
     * Обработчик связей
     * @var Relations_Handler|null
     */
    public $relations_handler = null;
    
    /**
     * Обработчик Options Pages
     * @var Options_Handler|null
     */
    public $options_handler = null;
    
    /**
     * Обработчик таксономий
     * @var Taxonomies_Handler|null
     */
    public $taxonomies_handler = null;
    
    /**
     * Регистратор features
     * @var Feature_Registrar|null
     */
    public $feature_registrar = null;
    
    /**
     * Получить экземпляр класса (Singleton)
     * 
     * @return Main
     */
    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Конструктор
     */
    private function __construct() {
        add_action('plugins_loaded', array($this, 'load_dependencies'), 1000);
        register_activation_hook(JETENGINE_MCP_PLUGIN_FILE, array($this, 'activate'));
        register_deactivation_hook(JETENGINE_MCP_PLUGIN_FILE, array($this, 'deactivate'));
    }
    
    /**
     * Загрузка зависимостей
     */
    public function load_dependencies() {
        // WordPress Feature API уже должен быть загружен системой версий
        if (!function_exists('wp_register_feature')) {
            // Загружаем WordPress Feature API через Composer как fallback
            if (file_exists(JETENGINE_MCP_PLUGIN_DIR . 'vendor/autoload.php')) {
                require_once JETENGINE_MCP_PLUGIN_DIR . 'vendor/autoload.php';
            }

            // Загружаем WordPress Feature API напрямую если через Composer не установлен
            if (!function_exists('wp_register_feature') && file_exists(JETENGINE_MCP_PLUGIN_DIR . 'vendor/automattic/wp-feature-api/wp-feature-api.php')) {
                require_once JETENGINE_MCP_PLUGIN_DIR . 'vendor/automattic/wp-feature-api/wp-feature-api.php';
            }
        }

        // Проверяем что Feature API загрузился
        if (!function_exists('wp_register_feature')) {
            add_action('admin_notices', array($this, 'feature_api_missing_notice'));
            error_log('JetEngine MCP Integration: WordPress Feature API не загружен. Установите: composer require automattic/wp-feature-api');
            return;
        }

        // Инициализируем плагин после загрузки зависимостей
        $this->init();
    }

    /**
     * Уведомление об отсутствии Feature API
     */
    public function feature_api_missing_notice() {
        echo '<div class="notice notice-error"><p>';
        echo '<strong>JetEngine MCP Integration:</strong> ';
        echo 'WordPress Feature API не найден. MCP-инструменты не зарегистрированы. ';
        echo 'Установите Feature API: <code>cd wp-content/plugins/jetengine-mcp-integration/ && composer require automattic/wp-feature-api</code>';
        echo '</p></div>';
    }
    
    /**
     * Инициализация плагина
     */
    public function init() {
        // Проверяем зависимости
        if (!$this->check_dependencies()) {
            add_action('admin_notices', array($this, 'dependency_notice'));
            return;
        }
        
        // Загружаем обработчики
        $this->load_handlers();
        
        // Инициализируем интеграцию
        $this->init_integration();
    }
    
    /**
     * Проверка зависимостей
     * 
     * @return bool
     */
    public function check_dependencies() {
        // Проверяем только JetEngine - WordPress Feature API проверим позже
        if (!class_exists('Jet_Engine') && !function_exists('jet_engine')) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Уведомление о зависимостях
     */
    public function dependency_notice() {
        $missing = array();
        
        if (!class_exists('Jet_Engine') && !function_exists('jet_engine')) {
            $missing[] = 'JetEngine';
        }
        
        if (!empty($missing)) {
            echo '<div class="notice notice-error"><p>';
            echo '<strong>JetEngine MCP Integration:</strong> ';
            echo 'Для работы плагина необходимо установить и активировать: ' . implode(', ', $missing);
            echo '</p></div>';
        }
    }
    
    /**
     * Загрузка обработчиков
     */
    private function load_handlers() {
        // Подключаем файлы обработчиков
        require_once JETENGINE_MCP_PLUGIN_DIR . 'includes/class-meta-handler.php';
        require_once JETENGINE_MCP_PLUGIN_DIR . 'includes/class-relations-handler.php';
        require_once JETENGINE_MCP_PLUGIN_DIR . 'includes/class-options-handler.php';
        require_once JETENGINE_MCP_PLUGIN_DIR . 'includes/class-taxonomies-handler.php';
        require_once JETENGINE_MCP_PLUGIN_DIR . 'includes/class-feature-registrar.php';
        
        // Инициализируем обработчики
        $this->meta_handler = new Meta_Handler();
        $this->relations_handler = new Relations_Handler();
        $this->options_handler = new Options_Handler();
        $this->taxonomies_handler = new Taxonomies_Handler();
        $this->feature_registrar = new Feature_Registrar($this);
    }
    
    /**
     * Инициализация интеграции
     */
    private function init_integration() {
        // Регистрируем функции после инициализации WordPress Feature API
        add_action('wp_feature_api_init', array($this->feature_registrar, 'register_all_features'));
    }
    
    /**
     * Проверка активности JetEngine
     * 
     * @return bool
     */
    public function is_jetengine_active() {
        return class_exists('Jet_Engine') || function_exists('jet_engine');
    }
    
    /**
     * Проверка активности Relations модуля
     * 
     * @return bool
     */
    public function is_relations_active() {
        return $this->is_jetengine_active() && 
               function_exists('jet_engine') && 
               jet_engine()->relations &&
               method_exists(jet_engine()->relations, 'get_active_relations');
    }
    
    /**
     * Активация плагина
     */
    public function activate() {
        // Проверяем зависимости при активации
        if (!$this->check_dependencies()) {
            wp_die(
                'Для работы плагина JetEngine MCP Integration необходимо установить и активировать JetEngine и WordPress Feature API. Запустите: composer require automattic/wp-feature-api',
                'Ошибка активации плагина'
            );
        }
        
        // Создаем опции плагина
        add_option('jetengine_mcp_version', JETENGINE_MCP_VERSION);
        
        // Очищаем кеш
        flush_rewrite_rules();
    }
    
    /**
     * Деактивация плагина
     */
    public function deactivate() {
        // Очищаем кеш
        flush_rewrite_rules();
    }
}

