<?php
/**
 * Обработчик таксономий JetEngine
 * 
 * @package JetEngineMCP
 */

namespace JetEngineMCP;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Taxonomies_Handler
 * Работа с таксономиями JetEngine
 */
class Taxonomies_Handler {
    
    /**
     * Конструктор
     */
    public function __construct() {
        // Инициализация если нужна
    }
    
    /**
     * Получение списка JetEngine таксономий
     * 
     * @param array $args Аргументы запроса
     * @return array
     */
    public function get_taxonomies_list($args) {
        try {
            $include_details = $args['include_details'] ?? false;

            if (!$this->is_jetengine_active()) {
                return array(
                    'success' => false,
                    'error' => 'JetEngine не активен'
                );
            }

            if (!jet_engine()->taxonomies) {
                return array(
                    'success' => false,
                    'error' => 'Модуль Taxonomies JetEngine не активен'
                );
            }

            $taxonomies = jet_engine()->taxonomies->data->get_items();
            $processed_taxonomies = array();

            foreach ($taxonomies as $taxonomy) {
                $processed_tax = array(
                    'id' => $taxonomy['id'],
                    'name' => $taxonomy['name'],
                    'slug' => $taxonomy['slug'],
                    'status' => $taxonomy['status'] ?? 'publish'
                );

                if ($include_details) {
                    $processed_tax['labels'] = maybe_unserialize($taxonomy['labels'] ?? array());
                    $processed_tax['args'] = maybe_unserialize($taxonomy['args'] ?? array());
                    $processed_tax['object_type'] = maybe_unserialize($taxonomy['object_type'] ?? array());
                    $processed_tax['meta_fields'] = maybe_unserialize($taxonomy['meta_fields'] ?? array());
                }

                $processed_taxonomies[] = $processed_tax;
            }

            return array(
                'success' => true,
                'taxonomies' => $processed_taxonomies,
                'total_count' => count($processed_taxonomies),
                'jetengine_active' => true,
                'include_details' => $include_details
            );

        } catch (\Exception $e) {
            return array(
                'success' => false,
                'error' => 'Ошибка при получении списка таксономий: ' . $e->getMessage()
            );
        }
    }

    /**
     * Получение конкретной JetEngine таксономии
     * 
     * @param array $args Аргументы запроса
     * @return array
     */
    public function get_taxonomy($args) {
        try {
            $taxonomy_id = intval($args['taxonomy_id']);

            if (!$this->is_jetengine_active()) {
                return array(
                    'success' => false,
                    'error' => 'JetEngine не активен'
                );
            }

            if (!jet_engine()->taxonomies) {
                return array(
                    'success' => false,
                    'error' => 'Модуль Taxonomies JetEngine не активен'
                );
            }

            $taxonomy_data = jet_engine()->taxonomies->data->get_item_for_edit($taxonomy_id);

            if (!$taxonomy_data) {
                return array(
                    'success' => false,
                    'error' => 'Таксономия с ID ' . $taxonomy_id . ' не найдена'
                );
            }

            $processed_taxonomy = array(
                'id' => $taxonomy_data['id'],
                'name' => $taxonomy_data['name'],
                'slug' => $taxonomy_data['slug'],
                'status' => $taxonomy_data['status'] ?? 'publish',
                'labels' => maybe_unserialize($taxonomy_data['labels'] ?? array()),
                'args' => maybe_unserialize($taxonomy_data['args'] ?? array()),
                'object_type' => maybe_unserialize($taxonomy_data['object_type'] ?? array()),
                'meta_fields' => maybe_unserialize($taxonomy_data['meta_fields'] ?? array())
            );

            return array(
                'success' => true,
                'taxonomy' => $processed_taxonomy,
                'jetengine_active' => true
            );

        } catch (\Exception $e) {
            return array(
                'success' => false,
                'error' => 'Ошибка при получении таксономии: ' . $e->getMessage()
            );
        }
    }

    /**
     * Создание нового термина в JetEngine таксономии
     * 
     * @param array $args Аргументы запроса
     * @return array
     */
    public function create_taxonomy_term($args) {
        try {
            if (!class_exists('Jet_Engine')) {
                return array(
                    'success' => false,
                    'error' => 'JetEngine не установлен или не активирован'
                );
            }

            $taxonomy = sanitize_text_field($args['taxonomy']);
            $name = sanitize_text_field($args['name']);
            $description = isset($args['description']) ? sanitize_textarea_field($args['description']) : '';
            $slug = isset($args['slug']) ? sanitize_title($args['slug']) : sanitize_title($name);
            $parent = isset($args['parent']) ? intval($args['parent']) : 0;
            $meta_fields = isset($args['meta_fields']) ? $args['meta_fields'] : array();

            if (!taxonomy_exists($taxonomy)) {
                return array(
                    'success' => false,
                    'error' => "Таксономия '{$taxonomy}' не существует"
                );
            }

            $term_data = wp_insert_term($name, $taxonomy, array(
                'description' => $description,
                'slug' => $slug,
                'parent' => $parent
            ));

            if (is_wp_error($term_data)) {
                return array(
                    'success' => false,
                    'error' => 'Ошибка при создании термина: ' . $term_data->get_error_message()
                );
            }

            $term_id = $term_data['term_id'];

            if (!empty($meta_fields) && is_array($meta_fields)) {
                foreach ($meta_fields as $field_name => $field_value) {
                    update_term_meta($term_id, $field_name, $field_value);
                }
            }

            $created_term = get_term($term_id, $taxonomy);

            return array(
                'success' => true,
                'term_id' => $term_id,
                'term' => array(
                    'term_id' => $created_term->term_id,
                    'name' => $created_term->name,
                    'slug' => $created_term->slug,
                    'taxonomy' => $created_term->taxonomy,
                    'description' => $created_term->description,
                    'parent' => $created_term->parent,
                    'count' => $created_term->count
                ),
                'meta_fields' => $meta_fields,
                'message' => "Термин '{$name}' успешно создан в таксономии '{$taxonomy}'"
            );

        } catch (\Exception $e) {
            return array(
                'success' => false,
                'error' => 'Ошибка при создании термина: ' . $e->getMessage()
            );
        }
    }

    /**
     * Получение терминов JetEngine таксономии
     * 
     * @param array $args Аргументы запроса
     * @return array
     */
    public function get_taxonomy_terms($args) {
        try {
            if (!class_exists('Jet_Engine')) {
                return array(
                    'success' => false,
                    'error' => 'JetEngine не установлен или не активирован'
                );
            }

            $taxonomy = sanitize_text_field($args['taxonomy']);
            $include_meta = isset($args['include_meta']) ? (bool)$args['include_meta'] : false;
            $per_page = isset($args['per_page']) ? intval($args['per_page']) : 50;
            $page = isset($args['page']) ? intval($args['page']) : 1;
            $search = isset($args['search']) ? sanitize_text_field($args['search']) : '';

            if (!taxonomy_exists($taxonomy)) {
                return array(
                    'success' => false,
                    'error' => "Таксономия '{$taxonomy}' не существует"
                );
            }

            $query_args = array(
                'taxonomy' => $taxonomy,
                'hide_empty' => false,
                'number' => $per_page,
                'offset' => ($page - 1) * $per_page,
                'orderby' => 'name',
                'order' => 'ASC'
            );

            if (!empty($search)) {
                $query_args['search'] = $search;
            }

            $terms = get_terms($query_args);

            if (is_wp_error($terms)) {
                return array(
                    'success' => false,
                    'error' => 'Ошибка при получении терминов: ' . $terms->get_error_message()
                );
            }

            $result_terms = array();
            foreach ($terms as $term) {
                $term_data = array(
                    'term_id' => $term->term_id,
                    'name' => $term->name,
                    'slug' => $term->slug,
                    'taxonomy' => $term->taxonomy,
                    'description' => $term->description,
                    'parent' => $term->parent,
                    'count' => $term->count
                );

                if ($include_meta) {
                    $term_data['meta'] = get_term_meta($term->term_id);
                }

                $result_terms[] = $term_data;
            }

            $total_count_args = $query_args;
            unset($total_count_args['number'], $total_count_args['offset']);
            $total_terms = get_terms($total_count_args);
            $total_count = is_array($total_terms) ? count($total_terms) : 0;

            return array(
                'success' => true,
                'taxonomy' => $taxonomy,
                'terms' => $result_terms,
                'total_count' => $total_count,
                'page' => $page,
                'per_page' => $per_page,
                'total_pages' => ceil($total_count / $per_page),
                'include_meta' => $include_meta
            );

        } catch (\Exception $e) {
            return array(
                'success' => false,
                'error' => 'Ошибка при получении терминов: ' . $e->getMessage()
            );
        }
    }

    /**
     * Привязка терминов таксономии к посту
     * 
     * @param array $args Аргументы запроса
     * @return array
     */
    public function assign_taxonomy_terms($args) {
        try {
            if (!class_exists('Jet_Engine')) {
                return array(
                    'success' => false,
                    'error' => 'JetEngine не установлен или не активирован'
                );
            }

            $post_id = intval($args['post_id']);
            $taxonomy = sanitize_text_field($args['taxonomy']);
            $terms = $args['terms'];
            $append = isset($args['append']) ? (bool)$args['append'] : false;

            $post = get_post($post_id);
            if (!$post) {
                return array(
                    'success' => false,
                    'error' => "Пост с ID {$post_id} не найден"
                );
            }

            if (!current_user_can('edit_post', $post_id)) {
                return array(
                    'success' => false,
                    'error' => 'Недостаточно прав для редактирования этого поста'
                );
            }

            if (!taxonomy_exists($taxonomy)) {
                return array(
                    'success' => false,
                    'error' => "Таксономия '{$taxonomy}' не существует"
                );
            }

            $result = wp_set_object_terms($post_id, $terms, $taxonomy, $append);

            if (is_wp_error($result)) {
                return array(
                    'success' => false,
                    'error' => 'Ошибка при привязке терминов: ' . $result->get_error_message()
                );
            }

            $assigned_terms = wp_get_object_terms($post_id, $taxonomy);
            $term_data = array();
            
            if (!is_wp_error($assigned_terms)) {
                foreach ($assigned_terms as $term) {
                    $term_data[] = array(
                        'term_id' => $term->term_id,
                        'name' => $term->name,
                        'slug' => $term->slug,
                        'description' => $term->description
                    );
                }
            }

            return array(
                'success' => true,
                'post_id' => $post_id,
                'post_title' => $post->post_title,
                'taxonomy' => $taxonomy,
                'assigned_terms' => $term_data,
                'terms_count' => count($term_data),
                'append_mode' => $append,
                'message' => "Термины успешно привязаны к посту '{$post->post_title}'"
            );

        } catch (\Exception $e) {
            return array(
                'success' => false,
                'error' => 'Ошибка при привязке терминов: ' . $e->getMessage()
            );
        }
    }

    /**
     * Получение терминов таксономии привязанных к посту
     * 
     * @param array $args Аргументы запроса
     * @return array
     */
    public function get_post_taxonomy_terms($args) {
        try {
            if (!class_exists('Jet_Engine')) {
                return array(
                    'success' => false,
                    'error' => 'JetEngine не установлен или не активирован'
                );
            }

            $post_id = intval($args['post_id']);
            $taxonomy = sanitize_text_field($args['taxonomy']);
            $include_meta = isset($args['include_meta']) ? (bool)$args['include_meta'] : false;

            $post = get_post($post_id);
            if (!$post) {
                return array(
                    'success' => false,
                    'error' => "Пост с ID {$post_id} не найден"
                );
            }

            if (!current_user_can('read_post', $post_id)) {
                return array(
                    'success' => false,
                    'error' => 'Недостаточно прав для просмотра этого поста'
                );
            }

            if (!taxonomy_exists($taxonomy)) {
                return array(
                    'success' => false,
                    'error' => "Таксономия '{$taxonomy}' не существует"
                );
            }

            $terms = wp_get_object_terms($post_id, $taxonomy);

            if (is_wp_error($terms)) {
                return array(
                    'success' => false,
                    'error' => 'Ошибка при получении терминов: ' . $terms->get_error_message()
                );
            }

            $result_terms = array();
            foreach ($terms as $term) {
                $term_data = array(
                    'term_id' => $term->term_id,
                    'name' => $term->name,
                    'slug' => $term->slug,
                    'taxonomy' => $term->taxonomy,
                    'description' => $term->description,
                    'parent' => $term->parent,
                    'count' => $term->count
                );

                if ($include_meta) {
                    $term_data['meta'] = get_term_meta($term->term_id);
                }

                $result_terms[] = $term_data;
            }

            return array(
                'success' => true,
                'post_id' => $post_id,
                'post_title' => $post->post_title,
                'post_type' => $post->post_type,
                'taxonomy' => $taxonomy,
                'terms' => $result_terms,
                'terms_count' => count($result_terms),
                'include_meta' => $include_meta
            );

        } catch (\Exception $e) {
            return array(
                'success' => false,
                'error' => 'Ошибка при получении терминов поста: ' . $e->getMessage()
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

