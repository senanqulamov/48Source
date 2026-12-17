# System health, feature flags, inspector and control console

Работают ли база данных, кеш, почта, планировщик и хранилище файлов.

- **Модуль:** Администрирование
- **Область прав:** Системные настройки

## Кто может пользоваться

| Роль | Просмотр | Создание | Изменение | Утверждение |
|---|---|---|---|---|
| Администратор | да | да | да | да |
| Закупщик | нет | нет | нет | нет |
| Поставщик | нет | нет | нет | нет |
| Продавец | нет | нет | нет | нет |
| Работник рынка | нет | нет | нет | нет |
| Выездной сотрудник поставщика | нет | нет | нет | нет |

## Страницы

### Запросы на демо

Люди, которые попросили показать систему на открытой странице. Напишите им, затем отметьте запрос.

Люди, которые попросили показать систему на открытой странице.

- **Адрес:** `/demo-requests`
- **Где находится:** Администратор: Система > Запросы на демо
- **Область прав:** Системные настройки (просмотр)
- **Столбцы таблицы:** "Получено", "Компания", "Контакт", "Что закупают", "Статус"
- **Поле поиска:** "Поиск по имени, компании или почте"
- **Кнопки:** "Вернуть в новые", "Закрыть", "Отметить: связались"

**Когда показывать нечего**

- No demo requests yet: They appear here when someone sends the form on the public page.

### Отзывы

Что люди отправили двойным щелчком на странице: их слова, страница и место, на которое они указали.

Что люди отправили двойным щелчком на странице.

- **Адрес:** `/feedback`
- **Где находится:** Администратор: Система > Отзывы
- **Область прав:** Системные настройки (просмотр)
- **Столбцы таблицы:** "Получено", "Вид", "Сообщение", "Страница", "От", "Статус"
- **Поле поиска:** "Поиск по тексту или странице"
- **Кнопки:** "Вернуть в новые", "Сохранить заметку", "Отметить как готово"
- **Поля:** "Заметка для команды"

**Когда показывать нечего**

- No feedback yet: It appears here when someone double clicks a page and sends a message.

**Что должно быть в каждом поле**

- `note: nullable|string|max:2000`

### Inspector

Every night the stored figures, document chains and permissions are worked out again from the records they come from. Here is what does not add up. Nothing is changed automatically.

Every stored figure, document chain and permission worked out again from its records, and what does not add up.

- **Адрес:** `/system/inspector`
- **Где находится:** Администратор: Система > Inspector
- **Область прав:** Системные настройки (просмотр)
- **Столбцы таблицы:** "Severity", "What does not add up", "Запись", "Should be", "Stored", "Detail", "First seen", "Записи"
- **Кнопки:** "Run now", "All areas…"
- **Разделы страницы:** "Результаты", "Who can see what - Records each role's first active person sees, as the pages filter them. A dash: no permission for that page."

**Когда показывать нечего**

- Nothing here … Nothing to report: No findings match this filter. Clear it to see the rest. … Every figure that was checked adds up.

### Система

**Состояние системы.** Работают ли база данных, кеш, почта, планировщик и хранилище файлов.

**Что здесь можно сделать**

- Проверить каждую службу с одного взгляда

Работают ли база данных, кеш, почта, планировщик и хранилище файлов.

- **Адрес:** `/system/health`
- **Где находится:** Администратор: Система > Состояние системы
- **Область прав:** Системные настройки (просмотр)
- **Вкладки:** "Услуги", "Валюты"
- **Показатели вверху:** "Overall (services working)", "Писем с ошибкой сегодня", "Events today (logged actions)", "Доставка почты"
- **Кнопки:** "Проверить снова", "Switch off / Switch on", "Импорт поставщиков", "Экспорт в бухгалтерию", "Экспорт RFQ", "Deactivate / Activate", "Добавить валюту", "Шаблон", "Импорт"
- **Разделы страницы:** "Services - Checked each time this page opens", "Feature flags - Changes take effect at once and are logged", "Импорт и экспорт", "Currencies - Active currencies can be chosen on requests, quotations and contracts", "Добавить валюту", "Import suppliers - Excel or CSV, checked row by row", "Последние импорты"
- **Поля:** "Код", "Название"

**Примечания на странице**

- Импорт принимает .xlsx и .csv по шаблонам 48Source. Каждый список выгружает то, что показывает.
- … supplier(s) added. ($report['errors']) … row(s) were skipped: ($report['errors'] as $e)…

**Что должно быть в каждом поле**

- `file: required|file|mimes:xlsx,csv,txt|max:2048`

### Система

**Переключатели функций.** Включение и отключение дополнительных функций для всей организации.

**Что здесь можно сделать**

- Включить или отключить функцию

Включение и отключение дополнительных функций для всей организации.

- **Адрес:** `/system/flags`
- **Где находится:** Администратор: Система > Переключатели функций
- **Область прав:** Системные настройки (просмотр)
- **Вкладки:** "Услуги", "Валюты"
- **Показатели вверху:** "Overall (services working)", "Писем с ошибкой сегодня", "Events today (logged actions)", "Доставка почты"
- **Кнопки:** "Проверить снова", "Switch off / Switch on", "Импорт поставщиков", "Экспорт в бухгалтерию", "Экспорт RFQ", "Deactivate / Activate", "Добавить валюту", "Шаблон", "Импорт"
- **Разделы страницы:** "Services - Checked each time this page opens", "Feature flags - Changes take effect at once and are logged", "Импорт и экспорт", "Currencies - Active currencies can be chosen on requests, quotations and contracts", "Добавить валюту", "Import suppliers - Excel or CSV, checked row by row", "Последние импорты"
- **Поля:** "Код", "Название"

**Примечания на странице**

- Импорт принимает .xlsx и .csv по шаблонам 48Source. Каждый список выгружает то, что показывает.
- … supplier(s) added. ($report['errors']) … row(s) were skipped: ($report['errors'] as $e)…

**Что должно быть в каждом поле**

- `file: required|file|mimes:xlsx,csv,txt|max:2048`

### Панель управления

Только для владельца-поставщика. Включайте и выключайте модули и таблицы, проверяйте лицензию и блокируйте приложение.

Vendor owner console: modules, data, license and the application lock.

- **Адрес:** `/control/{tab?}`
- **Где находится:** Нет в меню: открывается с другой страницы
- **Вкладки:** "Обзор", "Модули", "Данные и таблицы", "Лицензия", "Журнал аудита", "Блокировка"
- **Столбцы таблицы:** "Таблица", "Строк", "Относится к", "Доступно"
- **Кнопки:** "Переключить", "Проверить снова", "Разблокировать приложение", "Заблокировать сейчас"
- **Разделы страницы:** "Этот экземпляр", "Modules and submodules - Off hides the menu and refuses the routes. The stored data is kept.", "Data and tables - A table under an off module is locked. Turning one off hides its feature; the rows stay.", "Owner audit log - Every action in this console, kept apart from the application."
- **Поля:** "Подтвердите паролем", "Причина (хранится в журнале аудита)"

**Когда показывать нечего**

- Nothing yet: Owner actions appear here.

**Примечания на странице**

- Клиент согласился на проверку лицензии и блокировку в подписанном соглашении. Экран блокировки указывает поставщика и как с ним связаться.
- При блокировке каждая страница показывает экран блокировки, и сервер отклоняет каждое действие, а не просто скрывает. Пользователи сохраняют данные. Используйте при неоплате или в экстренном случае.
- Locked by … ($lockedAt) at … . ($lockReasonNow)Reason: …

**Что должно быть в каждом поле**

- `lockReason: required|string|max:300`
- `password: required|string`

## Правила, которые применяет система

- Код валюты состоит из трёх букв, например GBP.
- Дайте валюте название.
- … is already in the list.
- Хотя бы одна валюта должна оставаться активной.
- The file needs at least the column

## Сообщения, которые вы можете увидеть

- Inspector ran :n checks: :f findings (:new new, :res resolved).
- Валюта обновлена.
- {…[
- The application is locked for everyone but you.
- The application is open again.
- License re-checked.

## Частые вопросы

Q: Где находится System health, feature flags, inspector and control console?
A: Администратор: меню Система > Запросы на демо. Администратор: меню Система > Отзывы. Администратор: меню Система > Inspector. Администратор: меню Система > Состояние системы. Администратор: меню Система > Переключатели функций.

Q: У кого есть право «просмотр» в разделе System health, feature flags, inspector and control console?
A: Администратор.

Q: У кого есть право «создание» в разделе System health, feature flags, inspector and control console?
A: Администратор.

Q: У кого есть право «изменение» в разделе System health, feature flags, inspector and control console?
A: Администратор.

Q: У кого есть право «утверждение» в разделе System health, feature flags, inspector and control console?
A: Администратор.

Q: Что можно сделать на странице Запросы на демо?
A: Доступны кнопки: "Вернуть в новые", "Закрыть", "Отметить: связались".

Q: Что показывает список Запросы на демо?
A: Его столбцы: "Получено", "Компания", "Контакт", "Что закупают", "Статус".

Q: Что можно сделать на странице Отзывы?
A: Доступны кнопки: "Вернуть в новые", "Сохранить заметку", "Отметить как готово".

Q: Что показывает список Отзывы?
A: Его столбцы: "Получено", "Вид", "Сообщение", "Страница", "От", "Статус".

Q: Что можно сделать на странице Inspector?
A: Доступны кнопки: "Run now", "All areas…".

Q: Что показывает список Inspector?
A: Его столбцы: "Severity", "What does not add up", "Запись", "Should be", "Stored", "Detail", "First seen", "Записи".

Q: Что можно сделать на странице Система?
A: Доступны кнопки: "Проверить снова", "Switch off / Switch on", "Импорт поставщиков", "Экспорт в бухгалтерию", "Экспорт RFQ", "Deactivate / Activate", "Добавить валюту", "Шаблон", "Импорт".

Q: Что можно сделать на странице Система?
A: Доступны кнопки: "Проверить снова", "Switch off / Switch on", "Импорт поставщиков", "Экспорт в бухгалтерию", "Экспорт RFQ", "Deactivate / Activate", "Добавить валюту", "Шаблон", "Импорт".

Q: Что можно сделать на странице Панель управления?
A: Доступны кнопки: "Переключить", "Проверить снова", "Разблокировать приложение", "Заблокировать сейчас".

Q: Что показывает список Панель управления?
A: Его столбцы: "Таблица", "Строк", "Относится к", "Доступно".

Q: Почему система отклоняет действие в разделе System health, feature flags, inspector and control console?
A: Она отклоняет его, когда нарушено правило. Сообщения: Код валюты состоит из трёх букв, например GBP. | Дайте валюте название. | … is already in the list. | Хотя бы одна валюта должна оставаться активной. | The file needs at least the column
