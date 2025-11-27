# JetEngine MCP Integration

Плагин для интеграции JetEngine с Model Context Protocol (MCP) через WordPress Feature API.

## 📝 Описание

Этот плагин создает мост между JetEngine и [WordPress Feature API](https://github.com/Automattic/wp-feature-api), позволяя AI-агентам и LLM работать с пользовательскими метаполями JetEngine через стандартизированный интерфейс.

**Возможности:**
- Экспорт JetEngine метаполей через WordPress Feature API
- Совместимость с любыми MCP клиентами (включая [WordPress MCP](https://github.com/Automattic/wordpress-mcp))
- Валидация и типизация данных согласно схеме JetEngine
- Универсальное использование - не привязан к конкретному MCP серверу

## 🔧 Требования

- **WordPress** 5.0+
- **PHP** 8.0+
- **Composer** (для установки зависимостей)
- **JetEngine** (активный плагин)
- **WordPress Feature API** (устанавливается через Composer)

## 📦 Установка

1. **Установите JetEngine:**
   - Установите и активируйте [JetEngine](https://crocoblock.com/plugins/jetengine/)

2. **Установите плагин и зависимости:**
   ```bash
   # Скопируйте плагин в wp-content/plugins/jetengine-mcp-integration/
   cd wp-content/plugins/jetengine-mcp-integration/
   
   # Установите зависимости через Composer
   composer install --no-dev --optimize-autoloader
   ```

3. **Активируйте плагин:**
   - Активируйте плагин в админке WordPress
   - Плагин автоматически загрузит WordPress Feature API

4. **Настройте MCP (опционально):**
   - Если используете [WordPress MCP](https://github.com/Automattic/wordpress-mcp), настройте токены доступа
   - Функции JetEngine будут доступны через Feature API для любого MCP клиента

## 🛠️ Доступные функции MCP

### 1. `wp-je-get-meta-schema`
Получение схемы JetEngine метаполей для типа записи.

**Параметры:**
```json
{
  "post_type": "doctrors",
  "detailed": true  // необязательно, для подробной информации
}
```

**Ответ:**
```json
{
  "success": true,
  "post_type": "doctrors",
  "fields": [
    {
      "name": "specialization",
      "label": "Специализация",
      "type": "text",
      "required": true,
      "description": "Медицинская специализация врача",
      "validation": {"required": true, "max_length": 100}
    }
  ]
}
```

### 2. `wp_feature_je-update-meta`
Обновление JetEngine метаполей с валидацией.

**Параметры:**
```json
{
  "post_id": 123,
  "meta_fields": {
    "specialization": "Кардиология",
    "experience_years": 15,
    "phone": "+7 (999) 123-45-67"
  },
  "validate": true  // необязательно, по умолчанию true
}
```

### 3. `wp-je-get-meta`
Получение JetEngine метаполей с информацией о типах.

**Параметры:**
```json
{
  "post_id": 123,
  "field_name": "specialization",  // необязательно, для конкретного поля
  "include_schema": true  // необязательно, включить схему полей
}
```

### 4. `wp_feature_je-bulk-update-meta`
Массовое обновление JetEngine метаполей для нескольких записей.

**Параметры:**
```json
{
  "post_ids": [123, 124, 125],
  "meta_fields": {
    "status": "active",
    "updated_at": "2025-01-31"
  },
  "validate": true
}
```

### 5. `wp-je-validate-meta`
Валидация JetEngine метаполей без сохранения.

**Параметры:**
```json
{
  "post_type": "doctrors",
  "meta_fields": {
    "specialization": "Кардиология",
    "experience_years": "не число",  // будет ошибка валидации
    "email": "invalid-email"  // будет ошибка валидации
  }
}
```

## 🎯 Примеры использования

### Универсальный workflow для работы с записями

#### 1. Создание записи (через стандартный MCP)
```json
{
  "jsonrpc": "2.0",
  "id": 1,
  "method": "tools/call",
  "params": {
    "name": "mcp_wp_add_cpt",
    "arguments": {
      "post_type": "doctrors",
      "title": "Сидоров Петр Николаевич",
      "content": "Опытный врач-невролог...",
      "status": "publish"
    }
  }
}
```

#### 2. Получение схемы JetEngine полей
```json
{
  "jsonrpc": "2.0",
  "id": 2,
  "method": "tools/call",
  "params": {
    "name": "wp-je-get-meta-schema",
    "arguments": {
      "post_type": "doctrors",
      "detailed": true
    }
  }
}
```

#### 3. Обновление JetEngine метаполей
```json
{
  "jsonrpc": "2.0",
  "id": 3,
  "method": "tools/call",
  "params": {
    "name": "wp_feature_je-update-meta",
    "arguments": {
      "post_id": 123,
      "meta_fields": {
        "specialization": "Невролог",
        "experience_years": 12,
        "phone": "+7 (495) 123-45-67",
        "email": "sidorov@clinic.ru",
        "education": "Первый МГМУ им. Сеченова",
        "consultation_price": 2800
      },
      "validate": true
    }
  }
}
```

#### 4. Получение метаполей с типизацией
```json
{
  "jsonrpc": "2.0",
  "id": 4,
  "method": "tools/call",
  "params": {
    "name": "wp-je-get-meta",
    "arguments": {
      "post_id": 123,
      "include_schema": true
    }
  }
}
```

#### 5. Массовое обновление
```json
{
  "jsonrpc": "2.0",
  "id": 5,
  "method": "tools/call",
  "params": {
    "name": "wp_feature_je-bulk-update-meta",
    "arguments": {
      "post_ids": [123, 124, 125],
      "meta_fields": {
        "status": "verified",
        "last_check": "2025-01-31"
      }
    }
  }
}
```

#### 6. Валидация перед сохранением
```json
{
  "jsonrpc": "2.0",
  "id": 6,
  "method": "tools/call",
  "params": {
    "name": "wp-je-validate-meta",
    "arguments": {
      "post_type": "doctrors",
      "meta_fields": {
        "specialization": "Кардиология",
        "experience_years": 15,
        "email": "doctor@example.com"
      }
    }
  }
}
```

## 🔒 Безопасность

- **Проверка прав доступа**: Все операции проверяют права пользователя WordPress
- **Валидация данных**: Входные данные проходят валидацию
- **Обработка ошибок**: Подробные сообщения об ошибках
- **Безопасное сохранение**: Использует стандартные функции WordPress

## 🧩 Поддерживаемые типы полей JetEngine

- ✅ **Text** - текстовые поля
- ✅ **Number** - числовые поля
- ✅ **Textarea** - многострочный текст
- ✅ **Select** - выпадающие списки
- ✅ **Checkbox** - чекбоксы (boolean)
- ✅ **Radio** - радиокнопки
- ✅ **Date/Time** - даты и время
- ✅ **Media** - медиафайлы
- ✅ **Repeater** - повторяющиеся поля
- ✅ **WYSIWYG** - визуальный редактор

## 🐛 Отладка

Включите отладку WordPress для просмотра логов:

```php
// wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

Логи доступны в `/wp-content/debug.log`.

## 🔄 Совместимость

- **WordPress**: 5.0+
- **JetEngine**: Все версии
- **PHP**: 8.0+
- **WordPress Feature API**: v0.1.7+
- **WordPress MCP**: v0.2.5+ (опционально)

## 📞 Поддержка

При возникновении проблем:

1. **Проверьте зависимости:**
   - JetEngine активен
   - WordPress Feature API установлен через Composer (`composer show automattic/wp-feature-api`)

2. **Проверьте установку:**
   ```bash
   cd wp-content/plugins/jetengine-mcp-integration/
   composer install --no-dev
   ```

3. **Проверьте логи WordPress** на наличие ошибок

4. **Права доступа:** убедитесь, что у пользователя есть права на редактирование постов

5. **MCP интеграция (если используется):**
   - WordPress MCP настроен корректно
   - Функции JetEngine появились в списке доступных инструментов

## 🎛️ Работа с JetEngine Options Pages

Плагин предоставляет полную поддержку для работы с JetEngine Options Pages через MCP.

### Доступные функции:

#### 1. `wp_feature_je-get-options-list` - Получение списка Options Pages

Получает список всех доступных Options Pages.

**Параметры:**
- `include_fields` (boolean, optional) - Включить схему полей для каждой Options Page (default: false)

**Пример использования:**
```bash
# Получить список всех Options Pages
curl -X POST http://localhost:8000/wp-json/wp-feature-api/v1/tools/wp_feature_je-get-options-list \
  -H "Content-Type: application/json" \
  -d '{"include_fields": true}'
```

**Пример ответа:**
```json
{
  "success": true,
  "options_pages": [
    {
      "id": 123,
      "slug": "site-settings",
      "name": "Настройки сайта",
      "labels": {
        "name": "Настройки сайта",
        "menu_name": "Настройки"
      },
      "icon": "dashicons-admin-generic",
      "capability": "manage_options",
      "fields": [...]
    }
  ],
  "total_count": 1
}
```

#### 2. `wp_feature_je-get-options-values` - Получение значений полей

Получает значения полей конкретной Options Page.

**Параметры:**
- `page_slug` (string, required) - Slug Options Page
- `field_names` (array, optional) - Массив имен полей для получения

**Пример использования:**
```bash
# Получить все значения Options Page
curl -X POST http://localhost:8000/wp-json/wp-feature-api/v1/tools/wp_feature_je-get-options-values \
  -H "Content-Type: application/json" \
  -d '{"page_slug": "site-settings"}'

# Получить только определенные поля
curl -X POST http://localhost:8000/wp-json/wp-feature-api/v1/tools/wp_feature_je-get-options-values \
  -H "Content-Type: application/json" \
  -d '{"page_slug": "site-settings", "field_names": ["site_title", "contact_email"]}'
```

**Пример ответа:**
```json
{
  "success": true,
  "page_slug": "site-settings",
  "field_values": {
    "site_title": "Мой сайт",
    "contact_email": "admin@example.com",
    "logo": {
      "id": 45,
      "url": "http://example.com/logo.png"
    }
  },
  "fields_count": 3
}
```

#### 3. `wp_feature_je-update-options-values` - Обновление значений полей

Обновляет значения полей Options Page.

**Параметры:**
- `page_slug` (string, required) - Slug Options Page
- `field_values` (object, required) - Объект с парами поле-значение для обновления
- `validate_fields` (boolean, optional) - Валидировать поля согласно схеме JetEngine (default: true)

**Пример использования:**
```bash
curl -X POST http://localhost:8000/wp-json/wp-feature-api/v1/tools/wp_feature_je-update-options-values \
  -H "Content-Type: application/json" \
  -d '{
    "page_slug": "site-settings",
    "field_values": {
      "site_title": "Новое название сайта",
      "contact_email": "new@example.com",
      "maintenance_mode": true
    },
    "validate_fields": true
  }'
```

**Пример ответа:**
```json
{
  "success": true,
  "page_slug": "site-settings",
  "updated_fields": ["site_title", "contact_email", "maintenance_mode"],
  "fields_count": 3,
  "message": "Значения Options Page успешно обновлены"
}
```

#### 4. `wp_feature_je-get-options-schema` - Получение схемы полей

Получает схему полей конкретной Options Page для понимания структуры.

**Параметры:**
- `page_slug` (string, required) - Slug Options Page

**Пример использования:**
```bash
curl -X POST http://localhost:8000/wp-json/wp-feature-api/v1/tools/wp_feature_je-get-options-schema \
  -H "Content-Type: application/json" \
  -d '{"page_slug": "site-settings"}'
```

**Пример ответа:**
```json
{
  "success": true,
  "page_slug": "site-settings",
  "schema": {
    "site_title": {
      "name": "site_title",
      "title": "Название сайта",
      "type": "text",
      "description": "Основное название сайта",
      "default": "",
      "required": true
    },
    "logo": {
      "name": "logo",
      "title": "Логотип",
      "type": "media",
      "description": "Логотип сайта",
      "default": null,
      "required": false,
      "is_multiple": false
    },
    "social_links": {
      "name": "social_links",
      "title": "Социальные сети",
      "type": "repeater",
      "description": "Ссылки на социальные сети",
      "is_multiple": true,
      "sub_fields": {
        "platform": {
          "type": "select",
          "title": "Платформа"
        },
        "url": {
          "type": "text",
          "title": "URL"
        }
      }
    }
  },
  "fields_count": 3
}
```

### Практические примеры использования:

#### Пример 1: Получение настроек сайта
```python
# Получаем все настройки сайта
response = mcp_client.call_tool("wp_feature_je-get-options-values", {
    "page_slug": "site-settings"
})

settings = response["field_values"]
print(f"Название сайта: {settings['site_title']}")
print(f"Email: {settings['contact_email']}")
```

#### Пример 2: Обновление настроек
```python
# Обновляем несколько настроек сразу
mcp_client.call_tool("wp_feature_je-update-options-values", {
    "page_slug": "site-settings",
    "field_values": {
        "maintenance_mode": True,
        "maintenance_message": "Сайт временно недоступен"
    }
})
```

#### Пример 3: Работа с сложными полями
```python
# Обновляем repeater поле с социальными сетями
mcp_client.call_tool("wp_feature_je-update-options-values", {
    "page_slug": "site-settings",
    "field_values": {
        "social_links": [
            {
                "platform": "facebook",
                "url": "https://facebook.com/mysite"
            },
            {
                "platform": "twitter", 
                "url": "https://twitter.com/mysite"
            }
        ]
    }
})
```

### Важные замечания:

1. **Права доступа**: Для работы с Options Pages требуется capability `manage_options`
2. **Валидация**: По умолчанию все поля валидируются согласно их схеме JetEngine
3. **Типы полей**: Поддерживаются все типы полей JetEngine включая repeater, media, gallery
4. **Хранение**: Поддерживаются оба типа хранения Options Pages: default и separate

## 📄 Лицензия

GPL v2 или более поздняя версия.

---

Создано с ❤️ для интеграции JetEngine и WordPress MCP.