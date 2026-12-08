# LeadControl — Task 001: аудит существующего backend

Аудит выполнен только по текущим файлам Laravel-проекта. Код, конфигурация и БД не изменялись; тесты и миграции не запускались. В рабочем дереве уже были посторонние незакоммиченные изменения в двух миграционных/seed-файлах, `lang/ru/cabinet.php` и `BroadcastLifecycleTest.php`; я их не трогал. Выводы о production-инфраструктуре и фактических данных БД ниже не считаются подтверждёнными.

## 1. Текущая архитектура и стек

| Область | Подтверждено кодом |
|---|---|
| Runtime | `laravel/framework` **13.5.0** по установленному пакету и `composer.lock`; `composer.json` требует PHP `^8.3`, локальный CLI — **PHP 8.5.0**. [composer.json](</C:/Users/karen/OneDrive/Desktop/projects/laravel/composer.json>) |
| БД | Локальный `.env` выбирает `mysql`; [config/database.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/config/database.php>) также поддерживает SQLite, MariaDB и PostgreSQL. Production engine не проверялся. |
| UI | Административные Blade-страницы, статические CSS/JS; в репозитории также есть Vite/Tailwind-зависимости, но наличие пакетов не доказывает, что текущий CRM UI требует сборки. [resources/views](</C:/Users/karen/OneDrive/Desktop/projects/laravel/resources/views>), [package.json](</C:/Users/karen/OneDrive/Desktop/projects/laravel/package.json>) |
| Доступ | Один Laravel `User` и стандартная session-authentication для admin-маршрутов; отдельной tenant-роли или tenant-aware политики в маршрутах нет. Публичные API, Telegram webhook и Telegram Web App — отдельные поверхности доступа. [routes/web.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/routes/web.php>), [LoginController.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/app/Http/Controllers/Auth/LoginController.php>) |
| Фоновые задачи | `leads:process-distribution` выполняется Scheduler каждую минуту с `withoutOverlapping(10)`. Таблицы jobs/failed_jobs есть, локальная `QUEUE_CONNECTION=database`, но исследованный путь распределения вызывается сервисами и scheduler, а не обнаруженным `ShouldQueue` job. Наличие production cron/worker не проверялось. [routes/console.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/routes/console.php>), [ProcessLeadDistributionCommand.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/app/Console/Commands/ProcessLeadDistributionCommand.php>) |
| Основные зависимости | Composer: Laravel, Tinker; dev — PHPUnit, Faker, Mockery, Pint, Pail. Внешние интеграции в коде: Telegram, OpenAI Realtime, почта, сайты Astro; Zadarma webhook присутствует, но его API-маршрут закомментирован. [routes/api.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/routes/api.php>), [config/services.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/config/services.php>) |

## 2. Схема данных

По миграциям и моделям обнаружены следующие группы таблиц. Это инвентаризация схемы, **не проверка фактического состояния production-БД**.

| Группа | Таблицы и существенные связи/ограничения |
|---|---|
| Доступ и инфраструктура | `users` (`email` unique), `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`. |
| Справочники и география | `categories` (`slug` unique), `cities` (`slug` unique), `districts` (принадлежит City), `city_master` (`master_id`,`city_id` unique), `master_categories` (`master_id`,`category_id` unique), `master_category_district` (unique по четырём ID). [миграции](</C:/Users/karen/OneDrive/Desktop/projects/laravel/database/migrations/2026_10_04_000002_create_master_category_district_table.php>), [City.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/app/Models/City.php>) |
| Клиент и распределение | `clients` (`phone` unique), `phone_calls` (`external_call_id` unique, `raw_payload` JSON), `leads` (City, District, Client, PhoneCall, Category; soft delete), `lead_master_responses`, `master_distribution_states`, `master_weight_changes`. У response уникальность включает `(lead_id,master_id,type,distribution_cycle)` и отдельную уникальность последовательности внутри lead/type/cycle. SWRR state уникален по `(master_id,category_id,city_id)`; `event_key` изменения веса уникален. [миграция циклов](</C:/Users/karen/OneDrive/Desktop/projects/laravel/database/migrations/2026_08_15_000001_add_distribution_cycle_to_leads_and_responses.php>), [Lead.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/app/Models/Lead.php>) |
| Результаты работ и финансы | `service_jobs` (Lead может быть null для subscription; собственные City, Client, Master, Category; soft delete), `job_status_histories`, `subscriptions`, `service_prices` (City, Category, цена, валюта/локализованные name и note). [ServiceJob.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/app/Models/ServiceJob.php>), [ServicePrice.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/app/Models/ServicePrice.php>) |
| Контроль и аналитика | `ip_request_logs`, `blocked_ips` (`ip_address` unique), `blocked_phones` (`phone` unique), `warranty_blocks` (один на ServiceJob), `lead_risk_reviews` (`service_job_id` unique, snapshot факторов JSON). |

Критичная оговорка для SaaS: большинство уникальных идентичностей сейчас **глобальные** (`clients.phone`, `masters.telegram_id`, `categories.slug`, `cities.slug`, IP/phone blocks). Для tenant isolation недостаточно добавить `tenant_id` только к `leads`: потребуется пересмотреть уникальные ключи, внешние связи, pivot-таблицы, lookup-запросы и исторические данные. Часть миграций использует явные FK с `restrict`/`cascade`/`nullOnDelete`, а, например, `master_category_district` содержит индексированные ID и составной unique без объявленных в этой миграции FK — это отдельный предмет проверки перед миграцией SaaS.

## 3. Фактический workflow распределения

1. **Создание.** Публичный вход — `POST /api/leads/from-site` через IP/phone middleware и [SiteLeadController.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/app/Http/Controllers/SiteLeadController.php>); ручной — [AdminLeadController.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/app/Http/Controllers/AdminLeadController.php>). [LeadCreationService::createFromIncomingData](</C:/Users/karen/OneDrive/Desktop/projects/laravel/app/Services/LeadCreationService.php:24>) в транзакции создаёт/находит Client, создаёт PhoneCall и Lead, затем запускает orchestrator. Ошибка отправки после сохранения репортится, а уже созданный Lead не откатывается.
2. **Eligibility.** [MasterEligibilityService::query/forLead](</C:/Users/karen/OneDrive/Desktop/projects/laravel/app/Services/MasterEligibilityService.php:13>) требует активного мастера, положительный `distribution_weight`, совпадающие City и Category; при включённом районном покрытии и заданном District — соответствующее активное покрытие. Ранее принявший и затем отказавшийся от этого Lead мастер исключается.
3. **Очередность.** [LeadDistributionService::buildSequence](</C:/Users/karen/OneDrive/Desktop/projects/laravel/app/Services/LeadDistributionService.php:561>) блокирует Lead, подходящих мастеров и SWRR state. Сначала строится последовательность `main`, затем `reserve`; внутри каждого pool действует persistent Smooth Weighted Round Robin. Состояние хранится по Master+Category+City, не по District.
4. **Предложения.** [LeadDistributionService](</C:/Users/karen/OneDrive/Desktop/projects/laravel/app/Services/LeadDistributionService.php>) материализует персональные response-записи. Personal имеет TTL; после исчерпания последовательности создаётся Broadcast для текущего `distribution_cycle`. Broadcast не истекает только из-за времени. [LeadDistributionOrchestrator.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/app/Services/LeadDistributionOrchestrator.php>) координирует отправку и переходы; scheduler обрабатывает истечение Personal и ожидающие доставки.
5. **Telegram.** [TelegramLeadMessageService.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/app/Services/TelegramLeadMessageService.php>) и [TelegramService.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/app/Services/TelegramService.php>) являются delivery-адаптером. Personal и Broadcast имеют разные response-записи; Broadcast отправляется новым сообщением. `broadcast_delivery_attempted_at` резервирует единственную попытку; неудачная попытка автоматически не повторяется.
6. **Принятие и отмена.** [LeadOfferAcceptanceService::accept](</C:/Users/karen/OneDrive/Desktop/projects/laravel/app/Services/LeadOfferAcceptanceService.php:40>) использует транзакцию и row locks для эксклюзивного принятия, сверяет актуальный cycle и eligibility, отменяет конкурирующие предложения и фиксирует владельца Lead. Telegram callback идёт через [TelegramWebhookController.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/app/Http/Controllers/Webhook/TelegramWebhookController.php>). «Не договорились» освобождает владение и может начать следующий цикл только по установленным условиям; принявший и отказавшийся мастер повторно не участвует. Конвертация в ServiceJob — отдельный шаг, а не автоматическое следствие claim.
7. **Раскрытие контакта.** Клиентский телефон содержится в Lead/PhoneCall; Telegram-сообщение и callback flow должны сохранять действующий момент раскрытия контакта. Перед SaaS-переносом это нужно зафиксировать отдельным contract-тестом по конкретным состояниям offer/accept — аудит не подтверждает, что произвольный новый канал безопасно повторит эту семантику.

Здесь нет обнаруженного отдельного event/listener или queued job, который являлся бы главным владельцем распределения: его ядро — перечисленные сервисы, записи состояния, Telegram callback и scheduler. Эти компоненты, их порядок операций и инварианты следует переносить **с сохранением поведения**, меняя границы tenant и транспорт через проверяемые адаптеры.

## 4. Повторное использование

| Классификация | Компоненты |
|---|---|
| Алгоритм сохранять практически без изменения | SWRR и последовательность main→reserve в `LeadDistributionService`; правила cycle, TTL/Broadcast и атомарного acceptance; идемпотентные события веса. Менять входные scope/identity можно лишь с регрессионными тестами. |
| Переиспользовать с tenant-адаптацией | `LeadCreationService`, `MasterEligibilityService`, модели Lead/Master/City/District/Category, state/response таблицы, scheduler, публичная защита, admin queries и метрики. |
| Опциональные модули | ServiceJob, подписки на обслуживание, прайсы, комиссии, warranty cabinet, Risk Control, Voice Assistant, рекрутинг мастеров. Они не обязательны для первого SaaS lead-distribution ядра. |
| Не переносить как общие правила | SPECIALIST-специфичные appliance категории и `washers`-совместимость, четыре исходных города и телефонные правила рынков, Yerevan fallback, один общий Telegram bot и его тексты, гарантийная/ремонтная коммерческая политика, конкретные Astro-домены. Примеры жёстких привязок: [LeadCreationService.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/app/Services/LeadCreationService.php:104>), [config/cabinet.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/config/cabinet.php>), [config/master_applications.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/config/master_applications.php>). |

## 5. Что потребуется для tenant isolation

Это **рекомендации**, не существующая функциональность.

- Ввести явную Tenant/Company boundary и обязательный tenant context на входе HTTP, webhook, scheduler и фоновой работы. City — подразделение tenant, не его замена.
- Tenant-owned записи и pivots (`cities`, `districts`, `categories`, `masters`, `clients`, `leads`, `responses`, `states`, `jobs`, prices, blocks, logs) должны проверяться на принадлежность одному tenant при записи и чтении. Уникальности вроде `clients.phone`, `categories.slug` и SWRR state нужно проектировать с tenant scope.
- Авторизацию расширить от одного общего `auth` до tenant membership и ролей. Одного UI-фильтра недостаточно: route binding, API-запросы, export/report и webhook lookup должны предотвращать cross-tenant ID access.
- Scheduler обязан обрабатывать записи каждого tenant в изолированном контексте; cache-lock, rate-limit и idempotency keys должны включать tenant, если политика не глобальная. Сейчас квота публичного Lead и блокировки ориентированы на IP/phone без tenant-разделения.
- Для embedded widget нужны tenant-bound public key/config, проверяемый источник и правила злоупотребления; секретный tenant context нельзя доверять полю формы. Integrations/webhooks требуют tenant-aware credentials, подписи, delivery audit и идемпотентности.
- Telegram identity и delivery нужно отделить от distribution decision. Выбор одного общего bot, отдельного bot на tenant или другого канала — продуктовое решение; нельзя просто добавить `tenant_id` к сообщению и оставить глобальный поиск мастера по `telegram_id`.
- Файлы (`masters.avatar_path`, временные вложения кандидатов), логи, очереди и бэкапы должны иметь понятную tenant-политику и срок хранения.

## 6. Локализация

Laravel имеет механизм `lang/*` и локализованные цены, но интерфейс и workflow не являются English-first: в [LoginController.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/app/Http/Controllers/Auth/LoginController.php>) есть русская строка ошибки, а бизнес-словари, сообщения и допустимые locale разбросаны по `config/*`, Blade, контроллерам и Telegram/Voice-сервисам. Например, публичный Lead принимает фиксированный набор `ru,hy,kk,uz,ka` в [SiteLeadController.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/app/Http/Controllers/SiteLeadController.php:53>). Для LeadControl нужны отдельные tenant-supported locales, английский базовый словарь UI/валидации/уведомлений и независимость языка от City или домена; денежные правила и география должны оставаться отдельными параметрами.

## 7. Покрытие тестами и пробелы

Сильные существующие Feature suites: [BroadcastLifecycleTest.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/tests/Feature/BroadcastLifecycleTest.php>) покрывает Personal→Broadcast, TTL, at-most-once delivery, конкурирующее принятие, повторные циклы, main/reserve, SWRR, веса и районный выбор; [LeadIpProtectionTest.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/tests/Feature/LeadIpProtectionTest.php>) — публичный вход и защиту; [AdminLeadIndexTest.php](</C:/Users/karen/OneDrive/Desktop/projects/laravel/tests/Feature/AdminLeadIndexTest.php>) — операционные выборки; также есть тесты мультигородских метрик, подписок, цен, гарантий и Risk Control. В этом read-only аудите они **не запускались**, поэтому их текущая успешность не утверждается.

Перед извлечением ядра нужны дополнительные SaaS-регрессии: два tenant с одинаковыми slug/телефоном/внешним ID; запрет cross-tenant связей и route binding; независимые SWRR state и веса; параллельное принятие внутри tenant и между tenant; scheduler и cache-lock isolation; webhook с неверным tenant/secret; повторная доставка и отказ интеграции; точный момент раскрытия контакта; locale fallback; миграция исторических SPECIALIST-записей в один tenant без смены порядка предложений.

## 8. Рекомендуемая архитектура и последовательность

Рекомендуется **не превращать текущую City в Tenant** и не клонировать текущий backend без границы данных. Минимальная целевая схема: `Tenant → Cities/Categories/Contractors/Clients/Leads`, tenant-scoped offer/state ledger и канально-нейтральный distribution core; Telegram — один из delivery adapters. Billing — отдельный контур, не часть транзакции выбора мастера. Английский UI — через Laravel localization; widget/API — через tenant-bound configuration и credentials.

Порядок внедрения:

1. Зафиксировать текущий distribution contract тестами и инвентаризировать все глобальные уникальности/запросы.
2. Спроектировать Tenant identity, membership, авторизацию, FK и стратегию миграции существующего SPECIALIST как одного tenant.
3. Ввести tenant scope в данные, запросы, state, locks, scheduler и webhook lookup; доказать изоляцию тестами.
4. Отделить Telegram delivery от решений распределения, сохранив Personal/Broadcast semantics.
5. Добавить tenant-configurable категории, географию и embeddable widget/public API.
6. Выполнить English-first локализацию и лишь затем добавить billing и необязательные ремонтные модули.

Главный технический риск — незаметно изменить рабочий алгоритм при добавлении tenant scope. Его следует считать неизменяемым контрактом, пока отдельные тесты не подтвердят идентичную очередь, lifecycle предложений и результат конкурентного принятия.
