<?php
/**
 * Регистратор MCP Features
 * 
 * @package JetEngineMCP
 */

namespace JetEngineMCP;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Feature_Registrar
 * Регистрация всех features для WordPress Feature API / MCP
 */
class Feature_Registrar {
    
    /**
     * Ссылка на главный класс плагина
     * @var Main
     */
    private $main;
    
    /**
     * Конструктор
     * 
     * @param Main $main Экземпляр главного класса
     */
    public function __construct(Main $main) {
        $this->main = $main;
    }
    
    /**
     * Регистрация всех features JetEngine для MCP
     */
    public function register_all_features() {
        if (!function_exists('wp_register_feature')) {
            return;
        }
        
        $this->register_meta_features();
        $this->register_relations_features();
        $this->register_options_features();
        $this->register_taxonomies_features();
    }
    
    /**
     * Регистрация features для работы с метаполями
     */
    private function register_meta_features() {
        // 1. Получение схемы метаполей
        wp_register_feature(array(
            'id' => 'wp-je/get-meta-schema',
            'name' => 'JE Get Meta Schema',
            'description' => 'Получить схему JetEngine метаполей для типа записи',
            'callback' => array($this->main->meta_handler, 'get_meta_fields_schema'),
            'type' => 'resource',
            'permission_callback' => function() {
                return current_user_can('edit_posts');
            },
            'input_schema' => array(
                'type' => 'object',
                'properties' => array(
                    'post_type' => array(
                        'type' => 'string',
                        'description' => 'Тип записи для получения схемы метаполей',
                    ),
                    'detailed' => array(
                        'type' => 'boolean',
                        'description' => 'Получить подробную информацию о полях (default: false)',
                        'default' => false
                    ),
                ),
                'required' => array('post_type')
            ),
        ));
        
        // 2. Обновление метаполей
        wp_register_feature(array(
            'id' => 'wp-je/update-meta',
            'name' => 'JE Update Meta',
            'description' => 'Обновить JetEngine метаполя с учетом типов полей и валидации',
            'callback' => array($this->main->meta_handler, 'update_jetengine_meta'),
            'type' => 'tool',
            'permission_callback' => function() {
                return current_user_can('edit_posts');
            },
            'input_schema' => array(
                'type' => 'object',
                'properties' => array(
                    'post_id' => array(
                        'type' => 'integer',
                        'description' => 'ID записи для обновления',
                    ),
                    'meta_fields' => array(
                        'type' => 'object',
                        'description' => 'Объект с JetEngine метаполями для обновления',
                    ),
                    'validate' => array(
                        'type' => 'boolean',
                        'description' => 'Валидировать поля согласно схеме JetEngine (default: true)',
                        'default' => true
                    ),
                ),
                'required' => array('post_id', 'meta_fields')
            ),
        ));
        
        // 3. Получение метаполей записи
        wp_register_feature(array(
            'id' => 'wp-je/get-meta',
            'name' => 'JE Get Meta',
            'description' => 'Получить JetEngine метаполя записи с информацией о типах полей',
            'callback' => array($this->main->meta_handler, 'get_jetengine_meta'),
            'type' => 'resource',
            'permission_callback' => function() {
                return current_user_can('read');
            },
            'input_schema' => array(
                'type' => 'object',
                'properties' => array(
                    'post_id' => array(
                        'type' => 'integer',
                        'description' => 'ID записи',
                    ),
                    'field_name' => array(
                        'type' => 'string',
                        'description' => 'Название конкретного метаполя (опционально)',
                    ),
                    'include_schema' => array(
                        'type' => 'boolean',
                        'description' => 'Включить информацию о схеме полей (default: false)',
                        'default' => false
                    ),
                ),
                'required' => array('post_id')
            ),
        ));
        
        // 4. Массовое обновление метаполей
        wp_register_feature(array(
            'id' => 'wp-je/bulk-update-meta',
            'name' => 'JE Bulk Update Meta',
            'description' => 'Массовое обновление JetEngine метаполей для нескольких записей',
            'callback' => array($this->main->meta_handler, 'bulk_update_meta'),
            'type' => 'tool',
            'permission_callback' => function() {
                return current_user_can('edit_posts');
            },
            'input_schema' => array(
                'type' => 'object',
                'properties' => array(
                    'post_ids' => array(
                        'type' => 'array',
                        'items' => array('type' => 'integer'),
                        'description' => 'Массив ID записей для обновления',
                    ),
                    'meta_fields' => array(
                        'type' => 'object',
                        'description' => 'Объект с JetEngine метаполями для применения ко всем записям',
                    ),
                    'validate' => array(
                        'type' => 'boolean',
                        'description' => 'Валидировать поля (default: true)',
                        'default' => true
                    ),
                ),
                'required' => array('post_ids', 'meta_fields')
            ),
        ));
        
        // 5. Валидация метаполей
        wp_register_feature(array(
            'id' => 'wp-je/validate-meta',
            'name' => 'JE Validate Meta',
            'description' => 'Валидировать JetEngine метаполя без сохранения',
            'callback' => array($this->main->meta_handler, 'validate_meta_fields'),
            'type' => 'resource',
            'permission_callback' => function() {
                return current_user_can('edit_posts');
            },
            'input_schema' => array(
                'type' => 'object',
                'properties' => array(
                    'post_type' => array(
                        'type' => 'string',
                        'description' => 'Тип записи для валидации',
                    ),
                    'meta_fields' => array(
                        'type' => 'object',
                        'description' => 'Объект с JetEngine метаполями для валидации',
                    ),
                ),
                'required' => array('post_type', 'meta_fields')
            ),
        ));
    }
    
    /**
     * Регистрация features для работы со связями
     */
    private function register_relations_features() {
        // 6. Получение списка связей
        wp_register_feature(array(
            'id' => 'wp-je/get-relations',
            'name' => 'JE Get Relations',
            'description' => 'Получить список всех доступных связей JetEngine',
            'callback' => array($this->main->relations_handler, 'get_relations_list'),
            'type' => 'resource',
            'permission_callback' => function() {
                return current_user_can('read');
            },
            'input_schema' => array(
                'type' => 'object',
                'properties' => array(
                    'include_details' => array(
                        'type' => 'boolean',
                        'description' => 'Включить подробную информацию о связях (default: false)',
                        'default' => false
                    ),
                ),
                'required' => array()
            ),
        ));
        
        // 7. Получение связанных элементов
        wp_register_feature(array(
            'id' => 'wp-je/get-related',
            'name' => 'JE Get Related',
            'description' => 'Получить связанные элементы для указанного объекта',
            'callback' => array($this->main->relations_handler, 'get_related_items'),
            'type' => 'resource',
            'permission_callback' => function() {
                return current_user_can('read');
            },
            'input_schema' => array(
                'type' => 'object',
                'properties' => array(
                    'relation_id' => array(
                        'type' => array('integer', 'string'),
                        'description' => 'ID связи или имя связи',
                    ),
                    'object_id' => array(
                        'type' => 'integer',
                        'description' => 'ID объекта для которого ищем связанные элементы',
                    ),
                    'context' => array(
                        'type' => 'string',
                        'description' => 'Контекст: "children" для получения дочерних, "parents" для родительских элементов',
                        'enum' => array('children', 'parents')
                    ),
                    'include_meta' => array(
                        'type' => 'boolean',
                        'description' => 'Включить метаданные связей (default: false)',
                        'default' => false
                    ),
                ),
                'required' => array('relation_id', 'object_id', 'context')
            ),
        ));
        
        // 8. Создание/обновление связей
        wp_register_feature(array(
            'id' => 'wp-je/update-relations',
            'name' => 'JE Update Relations',
            'description' => 'Создать или обновить связи между объектами',
            'callback' => array($this->main->relations_handler, 'update_relations'),
            'type' => 'tool',
            'permission_callback' => function() {
                return current_user_can('edit_posts');
            },
            'input_schema' => array(
                'type' => 'object',
                'properties' => array(
                    'relation_id' => array(
                        'type' => array('integer', 'string'),
                        'description' => 'ID связи или имя связи',
                    ),
                    'parent_id' => array(
                        'type' => 'integer',
                        'description' => 'ID родительского объекта',
                    ),
                    'child_id' => array(
                        'type' => 'integer',
                        'description' => 'ID дочернего объекта',
                    ),
                    'context' => array(
                        'type' => 'string',
                        'description' => 'Контекст обновления: "child" или "parent"',
                        'enum' => array('child', 'parent'),
                        'default' => 'child'
                    ),
                    'store_items_type' => array(
                        'type' => 'string',
                        'description' => 'Тип сохранения: "replace" - заменить, "update" - добавить',
                        'enum' => array('replace', 'update'),
                        'default' => 'replace'
                    ),
                    'meta' => array(
                        'type' => 'object',
                        'description' => 'Метаданные связи (ключ-значение)',
                    ),
                ),
                'required' => array('relation_id', 'parent_id', 'child_id')
            ),
        ));
        
        // 9. Удаление связей
        wp_register_feature(array(
            'id' => 'wp-je/delete-relations',
            'name' => 'JE Delete Relations',
            'description' => 'Удалить связи между объектами',
            'callback' => array($this->main->relations_handler, 'delete_relations'),
            'type' => 'tool',
            'permission_callback' => function() {
                return current_user_can('edit_posts');
            },
            'input_schema' => array(
                'type' => 'object',
                'properties' => array(
                    'relation_id' => array(
                        'type' => array('integer', 'string'),
                        'description' => 'ID связи или имя связи',
                    ),
                    'parent_id' => array(
                        'type' => 'integer',
                        'description' => 'ID родительского объекта',
                    ),
                    'child_id' => array(
                        'type' => 'integer',
                        'description' => 'ID дочернего объекта',
                    ),
                    'clear_meta' => array(
                        'type' => 'boolean',
                        'description' => 'Удалить также метаданные связи (default: true)',
                        'default' => true
                    ),
                ),
                'required' => array('relation_id', 'parent_id', 'child_id')
            ),
        ));
    }
    
    /**
     * Регистрация features для работы с Options Pages
     */
    private function register_options_features() {
        // 10. Получение списка Options Pages
        wp_register_feature(array(
            'id' => 'wp-je/get-options-list',
            'name' => 'JE Get Options List',
            'description' => 'Получить список всех доступных Options Pages JetEngine',
            'callback' => array($this->main->options_handler, 'get_options_pages_list'),
            'type' => 'resource',
            'permission_callback' => function() {
                return current_user_can('manage_options');
            },
            'input_schema' => array(
                'type' => 'object',
                'properties' => array(
                    'include_fields' => array(
                        'type' => 'boolean',
                        'description' => 'Включить схему полей для каждой Options Page (default: false)',
                        'default' => false,
                    ),
                ),
                'required' => array(),
            ),
        ));

        // 11. Получение значений Options Page
        wp_register_feature(array(
            'id' => 'wp-je/get-options-values',
            'name' => 'JE Get Options Values',
            'description' => 'Получить значения полей конкретной Options Page',
            'callback' => array($this->main->options_handler, 'get_options_page_values'),
            'type' => 'resource',
            'permission_callback' => function() {
                return current_user_can('manage_options');
            },
            'input_schema' => array(
                'type' => 'object',
                'properties' => array(
                    'page_slug' => array(
                        'type' => 'string',
                        'description' => 'Slug Options Page',
                    ),
                    'field_names' => array(
                        'type' => 'array',
                        'items' => array('type' => 'string'),
                        'description' => 'Массив имен полей для получения (если не указан, вернет все поля)',
                    ),
                ),
                'required' => array('page_slug'),
            ),
        ));

        // 12. Обновление значений Options Page
        wp_register_feature(array(
            'id' => 'wp-je/update-options-values',
            'name' => 'JE Update Options Values',
            'description' => 'Обновить значения полей Options Page',
            'callback' => array($this->main->options_handler, 'update_options_page_values'),
            'type' => 'tool',
            'permission_callback' => function() {
                return current_user_can('manage_options');
            },
            'input_schema' => array(
                'type' => 'object',
                'properties' => array(
                    'page_slug' => array(
                        'type' => 'string',
                        'description' => 'Slug Options Page',
                    ),
                    'field_values' => array(
                        'type' => 'object',
                        'description' => 'Объект с парами поле-значение для обновления',
                    ),
                    'validate_fields' => array(
                        'type' => 'boolean',
                        'description' => 'Валидировать поля согласно схеме JetEngine (default: true)',
                        'default' => true,
                    ),
                ),
                'required' => array('page_slug', 'field_values'),
            ),
        ));

        // 13. Получение схемы Options Page
        wp_register_feature(array(
            'id' => 'wp-je/get-options-schema',
            'name' => 'JE Get Options Schema',
            'description' => 'Получить схему полей конкретной Options Page',
            'callback' => array($this->main->options_handler, 'get_options_page_schema'),
            'type' => 'resource',
            'permission_callback' => function() {
                return current_user_can('manage_options');
            },
            'input_schema' => array(
                'type' => 'object',
                'properties' => array(
                    'page_slug' => array(
                        'type' => 'string',
                        'description' => 'Slug Options Page',
                    ),
                ),
                'required' => array('page_slug'),
            ),
        ));
    }
    
    /**
     * Регистрация features для работы с таксономиями
     */
    private function register_taxonomies_features() {
        // 14. Получение списка таксономий
        wp_register_feature(array(
            'id' => 'wp-je/get-taxonomies-list',
            'name' => 'JE Get Taxonomies List',
            'description' => 'Получить список всех доступных JetEngine таксономий',
            'callback' => array($this->main->taxonomies_handler, 'get_taxonomies_list'),
            'type' => 'resource',
            'permission_callback' => function() {
                return current_user_can('manage_options');
            },
            'input_schema' => array(
                'type' => 'object',
                'properties' => array(
                    'include_details' => array(
                        'type' => 'boolean',
                        'description' => 'Включить подробную информацию о таксономиях (default: false)',
                        'default' => false,
                    ),
                ),
            ),
        ));

        // 15. Получение конкретной таксономии
        wp_register_feature(array(
            'id' => 'wp-je/get-taxonomy',
            'name' => 'JE Get Taxonomy',
            'description' => 'Получить данные конкретной JetEngine таксономии',
            'callback' => array($this->main->taxonomies_handler, 'get_taxonomy'),
            'type' => 'resource',
            'permission_callback' => function() {
                return current_user_can('manage_options');
            },
            'input_schema' => array(
                'type' => 'object',
                'properties' => array(
                    'taxonomy_id' => array(
                        'type' => 'integer',
                        'description' => 'ID таксономии JetEngine',
                    ),
                ),
                'required' => array('taxonomy_id'),
            ),
        ));

        // 16. Создание термина
        wp_register_feature(array(
            'id' => 'wp-je/create-taxonomy-term',
            'name' => 'JE Create Term',
            'description' => 'Создать термин в JetEngine таксономии',
            'callback' => array($this->main->taxonomies_handler, 'create_taxonomy_term'),
            'type' => 'tool',
            'permission_callback' => function() {
                return current_user_can('manage_categories');
            },
            'input_schema' => array(
                'type' => 'object',
                'properties' => array(
                    'taxonomy' => array(
                        'type' => 'string',
                        'description' => 'Slug JetEngine таксономии',
                    ),
                    'name' => array(
                        'type' => 'string',
                        'description' => 'Название термина',
                    ),
                    'description' => array(
                        'type' => 'string',
                        'description' => 'Описание термина',
                    ),
                    'slug' => array(
                        'type' => 'string',
                        'description' => 'Slug термина (автоматически из названия если не указан)',
                    ),
                    'parent' => array(
                        'type' => 'integer',
                        'description' => 'ID родительского термина (для иерархических таксономий)',
                        'default' => 0,
                    ),
                    'meta_fields' => array(
                        'type' => 'object',
                        'description' => 'Метаполя термина (ключ-значение)',
                    ),
                ),
                'required' => array('taxonomy', 'name'),
            ),
        ));

        // 17. Получение терминов таксономии
        wp_register_feature(array(
            'id' => 'wp-je/get-taxonomy-terms',
            'name' => 'JE Get Terms',
            'description' => 'Получить термины JetEngine таксономии',
            'callback' => array($this->main->taxonomies_handler, 'get_taxonomy_terms'),
            'type' => 'resource',
            'permission_callback' => function() {
                return current_user_can('read');
            },
            'input_schema' => array(
                'type' => 'object',
                'properties' => array(
                    'taxonomy' => array(
                        'type' => 'string',
                        'description' => 'Slug JetEngine таксономии',
                    ),
                    'include_meta' => array(
                        'type' => 'boolean',
                        'description' => 'Включить метаполя терминов (default: false)',
                        'default' => false,
                    ),
                    'per_page' => array(
                        'type' => 'integer',
                        'description' => 'Количество терминов на странице (default: 50)',
                        'default' => 50,
                    ),
                    'page' => array(
                        'type' => 'integer',
                        'description' => 'Номер страницы (default: 1)',
                        'default' => 1,
                    ),
                    'search' => array(
                        'type' => 'string',
                        'description' => 'Поисковый запрос по названию термина',
                    ),
                ),
                'required' => array('taxonomy'),
            ),
        ));

        // 18. Привязка терминов к посту
        wp_register_feature(array(
            'id' => 'wp-je/assign-taxonomy-terms',
            'name' => 'JE Assign Terms',
            'description' => 'Привязать термины таксономии к посту',
            'callback' => array($this->main->taxonomies_handler, 'assign_taxonomy_terms'),
            'type' => 'tool',
            'permission_callback' => function() {
                return current_user_can('edit_posts');
            },
            'input_schema' => array(
                'type' => 'object',
                'properties' => array(
                    'post_id' => array(
                        'type' => 'integer',
                        'description' => 'ID поста',
                    ),
                    'taxonomy' => array(
                        'type' => 'string',
                        'description' => 'Slug таксономии',
                    ),
                    'terms' => array(
                        'type' => 'array',
                        'description' => 'Массив ID или slug терминов для привязки',
                        'items' => array(
                            'anyOf' => array(
                                array('type' => 'integer'),
                                array('type' => 'string')
                            )
                        ),
                    ),
                    'append' => array(
                        'type' => 'boolean',
                        'description' => 'Добавить к существующим терминам (true) или заменить (false)',
                        'default' => false,
                    ),
                ),
                'required' => array('post_id', 'taxonomy', 'terms'),
            ),
        ));

        // 19. Получение терминов поста
        wp_register_feature(array(
            'id' => 'wp-je/get-post-taxonomy-terms',
            'name' => 'JE Get Post Terms',
            'description' => 'Получить термины таксономии привязанные к посту',
            'callback' => array($this->main->taxonomies_handler, 'get_post_taxonomy_terms'),
            'type' => 'resource',
            'permission_callback' => function() {
                return current_user_can('read');
            },
            'input_schema' => array(
                'type' => 'object',
                'properties' => array(
                    'post_id' => array(
                        'type' => 'integer',
                        'description' => 'ID поста',
                    ),
                    'taxonomy' => array(
                        'type' => 'string',
                        'description' => 'Slug таксономии',
                    ),
                    'include_meta' => array(
                        'type' => 'boolean',
                        'description' => 'Включить метаполя терминов (default: false)',
                        'default' => false,
                    ),
                ),
                'required' => array('post_id', 'taxonomy'),
            ),
        ));
    }
}

