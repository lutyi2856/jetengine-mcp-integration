<?php
/**
 * Обработчик связей JetEngine (Relations)
 * 
 * @package JetEngineMCP
 */

namespace JetEngineMCP;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Relations_Handler
 * Работа со связями JetEngine
 */
class Relations_Handler {
    
    /**
     * Конструктор
     */
    public function __construct() {
        // Инициализация если нужна
    }
    
    /**
     * Получение списка всех связей JetEngine
     * 
     * @param array $args Аргументы запроса
     * @return array
     */
    public function get_relations_list($args) {
        try {
            $include_details = $args['include_details'] ?? false;
            
            if (!current_user_can('read')) {
                return array(
                    'success' => false,
                    'error' => 'Недостаточно прав для просмотра связей'
                );
            }
            
            if (!$this->is_relations_active()) {
                return array(
                    'success' => false,
                    'error' => 'JetEngine или модуль Relations не активен'
                );
            }

            $active_relations = jet_engine()->relations->get_active_relations();
            $relations_data = array();

            if (!empty($active_relations)) {
                foreach ($active_relations as $rel_id => $relation) {
                    if (!is_object($relation) || !method_exists($relation, 'get_relation_name')) {
                        continue;
                    }

                    $relation_info = array(
                        'id' => $rel_id,
                        'name' => $relation->get_relation_name(),
                        'parent_object' => $relation->get_args('parent_object'),
                        'child_object' => $relation->get_args('child_object'),
                    );

                    if ($include_details) {
                        $detail_data = array(
                            'parent_control' => $relation->get_args('parent_control'),
                            'child_control' => $relation->get_args('child_control'),
                            'rest_api_enabled' => !empty($relation->get_args('rest_api_enabled')),
                            'rest_base_url' => rest_url('/jet-rel/' . $rel_id),
                        );

                        if (method_exists($relation, 'is_single_parent')) {
                            $detail_data['is_single_parent'] = $relation->is_single_parent();
                        }
                        if (method_exists($relation, 'is_single_child')) {
                            $detail_data['is_single_child'] = $relation->is_single_child();
                        }
                        if (method_exists($relation, 'get_meta_fields')) {
                            $meta_fields = $relation->get_meta_fields();
                            $detail_data['has_meta_fields'] = !empty($meta_fields);
                            $detail_data['meta_fields'] = $meta_fields;
                        }

                        $relation_info = array_merge($relation_info, $detail_data);
                    }
                    
                    $relations_data[] = $relation_info;
                }
            }
            
            return array(
                'success' => true,
                'relations' => $relations_data,
                'total_count' => count($relations_data),
                'jetengine_active' => $this->is_jetengine_active(),
                'include_details' => $include_details
            );
            
        } catch (\Exception $e) {
            return array(
                'success' => false,
                'error' => $e->getMessage()
            );
        }
    }
    
    /**
     * Получение связанных элементов
     * 
     * @param array $args Аргументы запроса
     * @return array
     */
    public function get_related_items($args) {
        try {
            $relation_id = $args['relation_id'];
            $object_id = $args['object_id'];
            $context = $args['context'];
            $include_meta = $args['include_meta'] ?? false;
            
            if (!current_user_can('read')) {
                return array(
                    'success' => false,
                    'error' => 'Недостаточно прав для просмотра связей'
                );
            }
            
            $relation = $this->get_relation_by_id($relation_id);
            if (!$relation) {
                return array(
                    'success' => false,
                    'error' => 'Связь не найдена: ' . $relation_id
                );
            }
            
            $related_items = array();
            $meta_fields = $relation->get_meta_fields();
            
            switch ($context) {
                case 'children':
                    if (!method_exists($relation, 'get_children')) {
                        return array('success' => false, 'error' => 'Метод get_children не поддерживается в текущей версии JetEngine');
                    }
                    $raw_items = $relation->get_children($object_id, 'ids');
                    break;
                case 'parents':
                    if (!method_exists($relation, 'get_parents')) {
                        return array('success' => false, 'error' => 'Метод get_parents не поддерживается в текущей версии JetEngine');
                    }
                    $raw_items = $relation->get_parents($object_id, 'ids');
                    break;
                default:
                    return array(
                        'success' => false,
                        'error' => 'Неверный контекст. Используйте "children" или "parents"'
                    );
            }
            
            if (!empty($raw_items)) {
                foreach ($raw_items as $item_id) {
                    $item_data = array(
                        'id' => $item_id,
                    );
                    
                    if ($include_meta && !empty($meta_fields)) {
                        $parent_id = ($context === 'children') ? $object_id : $item_id;
                        $child_id = ($context === 'children') ? $item_id : $object_id;
                        
                        $all_meta = $relation->get_all_meta($parent_id, $child_id);
                        if (!empty($all_meta)) {
                            $item_data['meta'] = $all_meta;
                        }
                    }
                    
                    $related_items[] = $item_data;
                }
            }
            
            return array(
                'success' => true,
                'relation_id' => $relation_id,
                'object_id' => $object_id,
                'context' => $context,
                'related_items' => $related_items,
                'total_count' => count($related_items),
                'include_meta' => $include_meta
            );
            
        } catch (\Exception $e) {
            return array(
                'success' => false,
                'error' => $e->getMessage()
            );
        }
    }
    
    /**
     * Создание/обновление связей
     * 
     * @param array $args Аргументы запроса
     * @return array
     */
    public function update_relations($args) {
        try {
            $relation_id = $args['relation_id'];
            $parent_id = $args['parent_id'];
            $child_id = $args['child_id'];
            $context = $args['context'] ?? 'child';
            $store_items_type = $args['store_items_type'] ?? 'replace';
            $meta = $args['meta'] ?? array();
            
            if (!current_user_can('edit_posts')) {
                return array(
                    'success' => false,
                    'error' => 'Недостаточно прав для редактирования связей'
                );
            }
            
            $relation = $this->get_relation_by_id($relation_id);
            if (!$relation) {
                return array(
                    'success' => false,
                    'error' => 'Связь не найдена: ' . $relation_id
                );
            }
            
            if (class_exists('Jet_Engine\Relations\Forms\Manager')) {
                $forms_manager = \Jet_Engine\Relations\Forms\Manager::instance();
                $result = $forms_manager->update_related_items(array(
                    'relation' => $relation->get_id(),
                    'parent_id' => $parent_id,
                    'child_id' => $child_id,
                    'context' => $context,
                    'store_items_type' => $store_items_type,
                ));
                
                if (is_wp_error($result)) {
                    return array(
                        'success' => false,
                        'error' => $result->get_error_message()
                    );
                }
            } else {
                $result = $relation->update($parent_id, $child_id);
                if (!$result) {
                    return array(
                        'success' => false,
                        'error' => 'Не удалось создать связь'
                    );
                }
            }
            
            if (!empty($meta)) {
                $relation->update_all_meta($meta, $parent_id, $child_id);
            }
            
            return array(
                'success' => true,
                'relation_id' => $relation_id,
                'parent_id' => $parent_id,
                'child_id' => $child_id,
                'context' => $context,
                'store_items_type' => $store_items_type,
                'meta_updated' => !empty($meta),
                'message' => 'Связь успешно обновлена'
            );
            
        } catch (\Exception $e) {
            return array(
                'success' => false,
                'error' => $e->getMessage()
            );
        }
    }
    
    /**
     * Удаление связей
     * 
     * @param array $args Аргументы запроса
     * @return array
     */
    public function delete_relations($args) {
        try {
            $relation_id = $args['relation_id'];
            $parent_id = $args['parent_id'];
            $child_id = $args['child_id'];
            $clear_meta = $args['clear_meta'] ?? true;
            
            if (!current_user_can('edit_posts')) {
                return array(
                    'success' => false,
                    'error' => 'Недостаточно прав для удаления связей'
                );
            }
            
            $relation = $this->get_relation_by_id($relation_id);
            if (!$relation) {
                return array(
                    'success' => false,
                    'error' => 'Связь не найдена: ' . $relation_id
                );
            }
            
            $result = $relation->delete_rows($parent_id, $child_id, $clear_meta);
            
            if (!$result) {
                return array(
                    'success' => false,
                    'error' => 'Не удалось удалить связь'
                );
            }
            
            return array(
                'success' => true,
                'relation_id' => $relation_id,
                'parent_id' => $parent_id,
                'child_id' => $child_id,
                'meta_cleared' => $clear_meta,
                'message' => 'Связь успешно удалена'
            );
            
        } catch (\Exception $e) {
            return array(
                'success' => false,
                'error' => $e->getMessage()
            );
        }
    }
    
    // ==================== ВСПОМОГАТЕЛЬНЫЕ МЕТОДЫ ====================
    
    /**
     * Получение объекта связи по ID или имени
     * 
     * @param int|string $relation_id ID или имя связи
     * @return object|false
     */
    public function get_relation_by_id($relation_id) {
        if (!function_exists('jet_engine') || !jet_engine()->relations) {
            return false;
        }
        
        $relation = jet_engine()->relations->get_active_relations($relation_id);
        
        if (!$relation && is_string($relation_id)) {
            $all_relations = jet_engine()->relations->get_active_relations();
            foreach ($all_relations as $rel_id => $rel_obj) {
                if ($rel_obj->get_relation_name() === $relation_id) {
                    $relation = $rel_obj;
                    break;
                }
            }
        }
        
        return $relation;
    }
    
    /**
     * Проверка активности JetEngine
     * 
     * @return bool
     */
    private function is_jetengine_active() {
        return class_exists('Jet_Engine') || function_exists('jet_engine');
    }
    
    /**
     * Проверка активности Relations модуля
     * 
     * @return bool
     */
    private function is_relations_active() {
        return $this->is_jetengine_active() && 
               function_exists('jet_engine') && 
               jet_engine()->relations &&
               method_exists(jet_engine()->relations, 'get_active_relations');
    }
}

