<?php
/**
 * Обработчик Options Pages JetEngine
 * 
 * @package JetEngineMCP
 */

namespace JetEngineMCP;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Options_Handler
 * Работа с Options Pages JetEngine
 */
class Options_Handler {
    
    /**
     * Конструктор
     */
    public function __construct() {
        // Инициализация если нужна
    }
    
    /**
     * Получение списка всех Options Pages JetEngine
     * 
     * @param array $args Аргументы запроса
     * @return array
     */
    public function get_options_pages_list($args) {
        try {
            if (!$this->is_jetengine_active()) {
                return array(
                    'success' => false,
                    'error' => 'JetEngine не активен'
                );
            }

            if (!jet_engine()->options_pages || !isset(jet_engine()->options_pages->data)) {
                return array(
                    'success' => false,
                    'error' => 'Модуль Options Pages JetEngine не активен или не инициализирован'
                );
            }

            $include_fields = $args['include_fields'] ?? false;

            $options_pages = jet_engine()->options_pages->data->get_items();
            $result = array();

            foreach ($options_pages as $page) {
                $page_data = array(
                    'id' => $page['id'],
                    'slug' => $page['slug'],
                    'name' => maybe_unserialize($page['labels'])['name'] ?? $page['slug'],
                    'labels' => maybe_unserialize($page['labels']),
                    'icon' => $page['icon'] ?? 'dashicons-admin-generic',
                    'capability' => $page['capability'] ?? 'manage_options',
                    'position' => $page['position'] ?? null,
                    'parent' => $page['parent'] ?? '',
                );

                if ($include_fields) {
                    $fields = maybe_unserialize($page['meta_fields']) ?? array();
                    $page_data['fields'] = $fields;
                }

                $result[] = $page_data;
            }

            return array(
                'success' => true,
                'options_pages' => $result,
                'total_count' => count($result),
                'include_fields' => $include_fields
            );

        } catch (\Exception $e) {
            return array(
                'success' => false,
                'error' => 'Ошибка при получении списка Options Pages: ' . $e->getMessage()
            );
        }
    }

    /**
     * Получение значений полей Options Page
     * 
     * @param array $args Аргументы запроса
     * @return array
     */
    public function get_options_page_values($args) {
        try {
            $page_slug = $args['page_slug'];
            $field_names = $args['field_names'] ?? null;

            if (!$this->is_jetengine_active()) {
                return array(
                    'success' => false,
                    'error' => 'JetEngine не активен'
                );
            }

            if (!jet_engine()->options_pages || !isset(jet_engine()->options_pages->registered_pages)) {
                return array(
                    'success' => false,
                    'error' => 'Модуль Options Pages JetEngine не активен или не инициализирован'
                );
            }

            if (!isset(jet_engine()->options_pages->registered_pages[$page_slug])) {
                return array(
                    'success' => false,
                    'error' => 'Options Page с slug "' . $page_slug . '" не найдена'
                );
            }

            $page = jet_engine()->options_pages->registered_pages[$page_slug];
            $values = array();

            if ($field_names && is_array($field_names)) {
                foreach ($field_names as $field_name) {
                    $values[$field_name] = $page->get($field_name);
                }
            } else {
                $fields = $page->get_prepared_fields();
                foreach ($fields as $field_name => $field_config) {
                    if (isset($field_config['element']) && $field_config['element'] === 'control') {
                        $values[$field_name] = $page->get($field_name);
                    }
                }
            }

            return array(
                'success' => true,
                'page_slug' => $page_slug,
                'field_values' => $values,
                'fields_count' => count($values)
            );

        } catch (\Exception $e) {
            return array(
                'success' => false,
                'error' => 'Ошибка при получении значений Options Page: ' . $e->getMessage()
            );
        }
    }

    /**
     * Обновление значений полей Options Page
     * 
     * @param array $args Аргументы запроса
     * @return array
     */
    public function update_options_page_values($args) {
        try {
            $page_slug = $args['page_slug'];
            $field_values = $args['field_values'];
            $validate_fields = $args['validate_fields'] ?? true;

            if (!$this->is_jetengine_active()) {
                return array(
                    'success' => false,
                    'error' => 'JetEngine не активен'
                );
            }

            if (!jet_engine()->options_pages || !isset(jet_engine()->options_pages->registered_pages)) {
                return array(
                    'success' => false,
                    'error' => 'Модуль Options Pages JetEngine не активен или не инициализирован'
                );
            }

            if (!isset(jet_engine()->options_pages->registered_pages[$page_slug])) {
                return array(
                    'success' => false,
                    'error' => 'Options Page с slug "' . $page_slug . '" не найдена'
                );
            }

            $page = jet_engine()->options_pages->registered_pages[$page_slug];

            if ($validate_fields) {
                $prepared_fields = $page->get_prepared_fields();
                $validation_errors = array();

                foreach ($field_values as $field_name => $field_value) {
                    if (!isset($prepared_fields[$field_name])) {
                        $validation_errors[] = "Поле '{$field_name}' не существует в Options Page";
                        continue;
                    }
                }

                if (!empty($validation_errors)) {
                    return array(
                        'success' => false,
                        'error' => 'Ошибки валидации',
                        'validation_errors' => $validation_errors
                    );
                }
            }

            $page->update_options($field_values, false, $validate_fields);

            return array(
                'success' => true,
                'page_slug' => $page_slug,
                'updated_fields' => array_keys($field_values),
                'fields_count' => count($field_values),
                'message' => 'Значения Options Page успешно обновлены'
            );

        } catch (\Exception $e) {
            return array(
                'success' => false,
                'error' => 'Ошибка при обновлении значений Options Page: ' . $e->getMessage()
            );
        }
    }

    /**
     * Получение схемы полей Options Page
     * 
     * @param array $args Аргументы запроса
     * @return array
     */
    public function get_options_page_schema($args) {
        try {
            $page_slug = $args['page_slug'];

            if (!$this->is_jetengine_active()) {
                return array(
                    'success' => false,
                    'error' => 'JetEngine не активен'
                );
            }

            if (!jet_engine()->options_pages || !isset(jet_engine()->options_pages->registered_pages)) {
                return array(
                    'success' => false,
                    'error' => 'Модуль Options Pages JetEngine не активен или не инициализирован'
                );
            }

            if (!isset(jet_engine()->options_pages->registered_pages[$page_slug])) {
                return array(
                    'success' => false,
                    'error' => 'Options Page с slug "' . $page_slug . '" не найдена'
                );
            }

            $page = jet_engine()->options_pages->registered_pages[$page_slug];
            $prepared_fields = $page->get_prepared_fields();
            $schema = array();

            foreach ($prepared_fields as $field_name => $field_config) {
                if (isset($field_config['element']) && $field_config['element'] === 'control') {
                    $schema[$field_name] = array(
                        'name' => $field_name,
                        'title' => $field_config['title'] ?? $field_name,
                        'type' => $field_config['type'] ?? 'text',
                        'description' => $field_config['description'] ?? '',
                        'default' => $field_config['value'] ?? null,
                        'required' => !empty($field_config['required']),
                        'options' => $field_config['options'] ?? null,
                    );

                    if (in_array($field_config['type'], array('repeater', 'gallery', 'media'))) {
                        $schema[$field_name]['is_multiple'] = true;
                    }

                    if ($field_config['type'] === 'repeater' && !empty($field_config['fields'])) {
                        $schema[$field_name]['sub_fields'] = $field_config['fields'];
                    }
                }
            }

            return array(
                'success' => true,
                'page_slug' => $page_slug,
                'schema' => $schema,
                'fields_count' => count($schema)
            );

        } catch (\Exception $e) {
            return array(
                'success' => false,
                'error' => 'Ошибка при получении схемы Options Page: ' . $e->getMessage()
            );
        }
    }
    
    // ==================== ВСПОМОГАТЕЛЬНЫЕ МЕТОДЫ ====================
    
    /**
     * Проверка активности JetEngine
     * 
     * @return bool
     */
    private function is_jetengine_active() {
        return class_exists('Jet_Engine') || function_exists('jet_engine');
    }
}

