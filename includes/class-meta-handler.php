<?php
/**
 * Обработчик метаполей JetEngine
 * 
 * @package JetEngineMCP
 */

namespace JetEngineMCP;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Meta_Handler
 * Работа с JetEngine метаполями
 */
class Meta_Handler {
    
    /**
     * Конструктор
     */
    public function __construct() {
        // Инициализация если нужна
    }
    
    /**
     * Получение схемы JetEngine метаполей для типа записи
     * 
     * @param array $args Аргументы запроса
     * @return array
     */
    public function get_meta_fields_schema($args) {
        try {
            $post_type = sanitize_key($args['post_type'] ?? '');
            $detailed = $args['detailed'] ?? false;

            if (empty($post_type)) {
                return array('success' => false, 'error' => 'Параметр post_type обязателен');
            }

            if (!current_user_can('edit_posts')) {
                return array(
                    'success' => false,
                    'error' => 'Недостаточно прав для просмотра схемы метаполей'
                );
            }
            
            $schema_result = $this->get_jetengine_fields_schema($post_type, $detailed);
            
            return array(
                'success' => true,
                'post_type' => $post_type,
                'fields' => $schema_result,
                'jetengine_active' => $this->is_jetengine_active(),
                'detailed' => $detailed
            );
            
        } catch (\Exception $e) {
            return array(
                'success' => false,
                'error' => $e->getMessage()
            );
        }
    }
    
    /**
     * Обновление JetEngine метаполей с валидацией
     * 
     * @param array $args Аргументы запроса
     * @return array
     */
    public function update_jetengine_meta($args) {
        try {
            $post_id = absint($args['post_id'] ?? 0);
            $validate = $args['validate'] ?? true;

            if (empty($post_id)) {
                return array('success' => false, 'error' => 'Параметр post_id обязателен и должен быть числом');
            }

            if (!current_user_can('edit_post', $post_id)) {
                return array(
                    'success' => false,
                    'error' => 'Недостаточно прав для редактирования этой записи'
                );
            }
            
            $post = get_post($post_id);
            if (!$post) {
                return array(
                    'success' => false,
                    'error' => 'Запись с ID ' . $post_id . ' не найдена'
                );
            }
            
            if ($validate) {
                $validation_result = $this->validate_jetengine_fields($post->post_type, $args['meta_fields']);
                if (!$validation_result['success']) {
                    return $validation_result;
                }
            }
            
            $meta_result = $this->process_jetengine_meta_fields($post_id, $args['meta_fields']);
            
            return array_merge($meta_result, array(
                'post_id' => $post_id,
                'post_type' => $post->post_type,
                'post_url' => get_permalink($post_id),
                'validated' => $validate
            ));
            
        } catch (\Exception $e) {
            return array(
                'success' => false,
                'error' => $e->getMessage()
            );
        }
    }
    
    /**
     * Получение JetEngine метаполей с информацией о типах
     * 
     * @param array $args Аргументы запроса
     * @return array
     */
    public function get_jetengine_meta($args) {
        try {
            $post_id = $args['post_id'];
            $include_schema = $args['include_schema'] ?? false;
            
            if (!current_user_can('read_post', $post_id)) {
                return array(
                    'success' => false,
                    'error' => 'Недостаточно прав для чтения этой записи'
                );
            }
            
            $post = get_post($post_id);
            if (!$post) {
                return array(
                    'success' => false,
                    'error' => 'Запись с ID ' . $post_id . ' не найдена'
                );
            }
            
            $meta_data = array();
            $schema_info = array();
            
            if ($include_schema || !empty($args['field_name'])) {
                $schema_info = $this->get_jetengine_fields_schema($post->post_type, true);
            }
            
            if (!empty($args['field_name'])) {
                $field_name = $args['field_name'];
                $value = get_post_meta($post_id, $field_name, true);
                
                $processed_value = $this->process_field_value($value, $field_name, $schema_info);
                
                $meta_data[$field_name] = array(
                    'value' => $processed_value,
                    'raw_value' => $value,
                    'field_info' => $this->get_field_info($field_name, $schema_info)
                );
            } else {
                $jetengine_fields = $this->get_jetengine_field_names($post->post_type);
                
                foreach ($jetengine_fields as $field_name) {
                    $value = get_post_meta($post_id, $field_name, true);
                    $processed_value = $this->process_field_value($value, $field_name, $schema_info);
                    
                    $meta_data[$field_name] = array(
                        'value' => $processed_value,
                        'raw_value' => $value,
                        'field_info' => $this->get_field_info($field_name, $schema_info)
                    );
                }
            }
            
            $result = array(
                'success' => true,
                'post_id' => $post_id,
                'post_type' => $post->post_type,
                'post_title' => $post->post_title,
                'post_url' => get_permalink($post_id),
                'meta_fields' => $meta_data,
                'jetengine_active' => $this->is_jetengine_active()
            );
            
            if ($include_schema) {
                $result['schema'] = $schema_info;
            }
            
            return $result;
            
        } catch (\Exception $e) {
            return array(
                'success' => false,
                'error' => $e->getMessage()
            );
        }
    }
    
    /**
     * Массовое обновление JetEngine метаполей
     * 
     * @param array $args Аргументы запроса
     * @return array
     */
    public function bulk_update_meta($args) {
        try {
            $post_ids = $args['post_ids'];
            $meta_fields = $args['meta_fields'];
            $validate = $args['validate'] ?? true;
            
            $results = array();
            $success_count = 0;
            $error_count = 0;
            
            foreach ($post_ids as $post_id) {
                if (!current_user_can('edit_post', $post_id)) {
                    $results[$post_id] = array(
                        'success' => false,
                        'error' => 'Недостаточно прав для редактирования записи ' . $post_id
                    );
                    $error_count++;
                    continue;
                }
                
                $post = get_post($post_id);
                if (!$post) {
                    $results[$post_id] = array(
                        'success' => false,
                        'error' => 'Запись с ID ' . $post_id . ' не найдена'
                    );
                    $error_count++;
                    continue;
                }
                
                if ($validate) {
                    $validation_result = $this->validate_jetengine_fields($post->post_type, $meta_fields);
                    if (!$validation_result['success']) {
                        $results[$post_id] = $validation_result;
                        $error_count++;
                        continue;
                    }
                }
                
                $meta_result = $this->process_jetengine_meta_fields($post_id, $meta_fields);
                $results[$post_id] = array_merge($meta_result, array(
                    'post_type' => $post->post_type,
                    'post_title' => $post->post_title
                ));
                
                if ($meta_result['success']) {
                    $success_count++;
                } else {
                    $error_count++;
                }
            }
            
            return array(
                'success' => $error_count === 0,
                'total_processed' => count($post_ids),
                'success_count' => $success_count,
                'error_count' => $error_count,
                'results' => $results,
                'message' => sprintf('Обработано: %d успешно, %d с ошибками', $success_count, $error_count)
            );
            
        } catch (\Exception $e) {
            return array(
                'success' => false,
                'error' => $e->getMessage()
            );
        }
    }
    
    /**
     * Валидация JetEngine метаполей без сохранения
     * 
     * @param array $args Аргументы запроса
     * @return array
     */
    public function validate_meta_fields($args) {
        try {
            $post_type = $args['post_type'];
            $meta_fields = $args['meta_fields'];
            
            if (!current_user_can('edit_posts')) {
                return array(
                    'success' => false,
                    'error' => 'Недостаточно прав для валидации метаполей'
                );
            }
            
            $validation_result = $this->validate_jetengine_fields($post_type, $meta_fields);
            
            return array_merge($validation_result, array(
                'post_type' => $post_type,
                'validated_fields' => array_keys($meta_fields)
            ));
            
        } catch (\Exception $e) {
            return array(
                'success' => false,
                'error' => $e->getMessage()
            );
        }
    }
    
    // ==================== ВСПОМОГАТЕЛЬНЫЕ МЕТОДЫ ====================
    
    /**
     * Получение схемы JetEngine полей для типа записи
     * 
     * @param string $post_type Тип записи
     * @param bool $detailed Подробная информация
     * @return array
     */
    public function get_jetengine_fields_schema($post_type, $detailed = false) {
        $schema = array();
        
        if (function_exists('jet_engine') && jet_engine()->meta_boxes && method_exists(jet_engine()->meta_boxes, 'get_meta_fields_for_object')) {
            $meta_fields = jet_engine()->meta_boxes->get_meta_fields_for_object($post_type);
            if (!is_array($meta_fields)) {
                return $schema;
            }
            
            foreach ($meta_fields as $field) {
                $field_info = array(
                    'name' => $field['name'] ?? '',
                    'label' => $field['title'] ?? $field['label'] ?? '',
                    'type' => $field['type'] ?? 'text',
                    'required' => $field['is_required'] ?? false,
                );
                
                if ($detailed) {
                    $field_info = array_merge($field_info, array(
                        'description' => $field['description'] ?? '',
                        'default' => $field['default_val'] ?? '',
                        'options' => $this->format_field_options($field),
                        'validation' => $this->get_field_validation($field),
                        'conditional_logic' => $field['conditional_logic'] ?? array(),
                        'width' => $field['width'] ?? '100%',
                        'object_type' => $field['object_type'] ?? 'field'
                    ));
                }
                
                $schema[] = $field_info;
            }
        }
        
        return $schema;
    }
    
    /**
     * Валидация JetEngine полей
     * 
     * @param string $post_type Тип записи
     * @param array $meta_fields Метаполя для валидации
     * @return array
     */
    public function validate_jetengine_fields($post_type, $meta_fields) {
        $schema = $this->get_jetengine_fields_schema($post_type, true);
        $errors = array();
        $warnings = array();
        
        $schema_index = array();
        foreach ($schema as $field) {
            $schema_index[$field['name']] = $field;
        }
        
        foreach ($meta_fields as $field_name => $field_value) {
            if (!isset($schema_index[$field_name])) {
                $warnings[] = "Поле '{$field_name}' не найдено в схеме JetEngine для типа '{$post_type}'";
                continue;
            }
            
            $field_schema = $schema_index[$field_name];
            
            if ($field_schema['required'] && (empty($field_value) && $field_value !== '0' && $field_value !== 0)) {
                $errors[] = "Поле '{$field_name}' обязательно для заполнения";
                continue;
            }
            
            $validation_result = $this->validate_field_by_type($field_value, $field_schema);
            if (!$validation_result['valid']) {
                $errors[] = "Поле '{$field_name}': " . $validation_result['error'];
            }
        }
        
        return array(
            'success' => empty($errors),
            'errors' => $errors,
            'warnings' => $warnings,
            'message' => empty($errors) ? 'Валидация прошла успешно' : 'Найдены ошибки валидации'
        );
    }
    
    /**
     * Обработка JetEngine метаполей с учетом типов
     * 
     * @param int $post_id ID записи
     * @param array $meta_fields Метаполя
     * @return array
     */
    public function process_jetengine_meta_fields($post_id, $meta_fields) {
        $processed = 0;
        $errors = array();
        $processed_fields = array();
        
        $post = get_post($post_id);
        if (!$post) {
            return array(
                'success' => false,
                'error' => 'Запись не найдена',
                'processed' => 0
            );
        }
        
        $schema = $this->get_jetengine_fields_schema($post->post_type, true);
        $schema_index = array();
        foreach ($schema as $field) {
            $schema_index[$field['name']] = $field;
        }
        
        foreach ($meta_fields as $field_name => $field_value) {
            try {
                if (empty($field_name) || !is_string($field_name)) {
                    $errors[] = 'Неверное название поля: ' . $field_name;
                    continue;
                }
                
                if (isset($schema_index[$field_name])) {
                    $field_value = $this->process_field_value_for_save($field_value, $schema_index[$field_name]);
                }
                
                $result = update_post_meta($post_id, $field_name, $field_value);
                
                if ($result !== false) {
                    $processed++;
                    $processed_fields[$field_name] = $field_value;
                } else {
                    $errors[] = 'Не удалось сохранить поле: ' . $field_name;
                }
                
            } catch (\Exception $e) {
                $errors[] = 'Ошибка в поле ' . $field_name . ': ' . $e->getMessage();
            }
        }
        
        return array(
            'success' => empty($errors),
            'processed' => $processed,
            'errors' => $errors,
            'processed_fields' => $processed_fields,
            'message' => sprintf('Обработано полей: %d из %d', $processed, count($meta_fields))
        );
    }
    
    /**
     * Получение названий JetEngine полей для типа записи
     * 
     * @param string $post_type Тип записи
     * @return array
     */
    public function get_jetengine_field_names($post_type) {
        $schema = $this->get_jetengine_fields_schema($post_type);
        $field_names = array();
        
        foreach ($schema as $field) {
            $field_names[] = $field['name'];
        }
        
        return $field_names;
    }
    
    /**
     * Обработка значения поля согласно его типу
     * 
     * @param mixed $value Значение
     * @param string $field_name Имя поля
     * @param array $schema_info Информация о схеме
     * @return mixed
     */
    public function process_field_value($value, $field_name, $schema_info) {
        $field_info = $this->get_field_info($field_name, $schema_info);
        
        if (!$field_info) {
            return $value;
        }
        
        switch ($field_info['type']) {
            case 'number':
                return is_numeric($value) ? (float)$value : $value;
            
            case 'checkbox':
                return (bool)$value;
            
            case 'date':
            case 'datetime':
                if (!empty($value) && is_string($value)) {
                    $timestamp = strtotime($value);
                    if ($timestamp !== false) {
                        return array(
                            'formatted' => date('Y-m-d H:i:s', $timestamp),
                            'timestamp' => $timestamp,
                            'raw' => $value
                        );
                    }
                }
                return $value;
            
            case 'media':
                if (is_numeric($value)) {
                    $attachment = get_post($value);
                    if ($attachment) {
                        return array(
                            'id' => (int)$value,
                            'url' => wp_get_attachment_url($value),
                            'title' => $attachment->post_title,
                            'filename' => basename(get_attached_file($value))
                        );
                    }
                }
                return $value;
            
            case 'select':
            case 'radio':
                if (isset($field_info['options']) && !empty($field_info['options'])) {
                    return array(
                        'value' => $value,
                        'available_options' => $field_info['options']
                    );
                }
                return $value;
            
            default:
                return $value;
        }
    }
    
    /**
     * Получение информации о поле из схемы
     * 
     * @param string $field_name Имя поля
     * @param array $schema_info Информация о схеме
     * @return array|null
     */
    public function get_field_info($field_name, $schema_info) {
        foreach ($schema_info as $field) {
            if ($field['name'] === $field_name) {
                return $field;
            }
        }
        return null;
    }
    
    /**
     * Форматирование опций поля
     * 
     * @param array $field Поле
     * @return array
     */
    private function format_field_options($field) {
        $options = array();
        
        if (!empty($field['options'])) {
            if (is_array($field['options'])) {
                foreach ($field['options'] as $option) {
                    if (is_array($option)) {
                        $options[] = array(
                            'value' => $option['key'] ?? '',
                            'label' => $option['value'] ?? ''
                        );
                    }
                }
            }
        }
        
        return $options;
    }
    
    /**
     * Получение правил валидации для поля
     * 
     * @param array $field Поле
     * @return array
     */
    private function get_field_validation($field) {
        $validation = array();
        
        if (isset($field['is_required']) && $field['is_required']) {
            $validation['required'] = true;
        }
        
        if (isset($field['max_length']) && !empty($field['max_length'])) {
            $validation['max_length'] = (int)$field['max_length'];
        }
        
        if (isset($field['min_length']) && !empty($field['min_length'])) {
            $validation['min_length'] = (int)$field['min_length'];
        }
        
        return $validation;
    }
    
    /**
     * Валидация значения по типу поля
     * 
     * @param mixed $value Значение
     * @param array $field_schema Схема поля
     * @return array
     */
    private function validate_field_by_type($value, $field_schema) {
        $type = $field_schema['type'];
        
        switch ($type) {
            case 'number':
                if (!is_numeric($value)) {
                    return array('valid' => false, 'error' => 'Значение должно быть числом');
                }
                break;
            
            case 'email':
                if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    return array('valid' => false, 'error' => 'Неверный формат email');
                }
                break;
            
            case 'url':
                if (!empty($value) && !filter_var($value, FILTER_VALIDATE_URL)) {
                    return array('valid' => false, 'error' => 'Неверный формат URL');
                }
                break;
            
            case 'date':
            case 'datetime':
                if (!empty($value) && strtotime($value) === false) {
                    return array('valid' => false, 'error' => 'Неверный формат даты');
                }
                break;
        }
        
        if (in_array($type, array('text', 'textarea', 'wysiwyg')) && isset($field_schema['validation'])) {
            $validation = $field_schema['validation'];
            $length = strlen($value);
            
            if (isset($validation['max_length']) && $length > $validation['max_length']) {
                return array('valid' => false, 'error' => "Максимальная длина: {$validation['max_length']} символов");
            }
            
            if (isset($validation['min_length']) && $length < $validation['min_length']) {
                return array('valid' => false, 'error' => "Минимальная длина: {$validation['min_length']} символов");
            }
        }
        
        return array('valid' => true);
    }
    
    /**
     * Обработка значения поля для сохранения
     * 
     * @param mixed $value Значение
     * @param array $field_schema Схема поля
     * @return mixed
     */
    private function process_field_value_for_save($value, $field_schema) {
        $type = $field_schema['type'];
        
        switch ($type) {
            case 'number':
                return is_numeric($value) ? (float)$value : $value;
            
            case 'checkbox':
                return $value ? '1' : '0';
            
            case 'date':
                if (!empty($value) && strtotime($value) !== false) {
                    return date('Y-m-d', strtotime($value));
                }
                return $value;
            
            case 'datetime':
                if (!empty($value) && strtotime($value) !== false) {
                    return date('Y-m-d H:i:s', strtotime($value));
                }
                return $value;
            
            default:
                return $value;
        }
    }
    
    /**
     * Проверка активности JetEngine
     * 
     * @return bool
     */
    private function is_jetengine_active() {
        return class_exists('Jet_Engine') || function_exists('jet_engine');
    }
}

