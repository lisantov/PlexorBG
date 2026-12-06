# Справочник функций PlexorBG (технический)

> Пользовательские функции системы (просмотр новостей, решение тренажёров, модерация и т.д.) — в [system-functions.md](./system-functions.md).

Документ описывает **публичные** методы прикладного слоя: `Support`, `Services`, `Actions`, `Jobs`, контракты прогона тестов, парсеры, а также **HTTP-точки входа** контроллеров (какие функции вызывают).

Обозначения:

- **Успех** — основной ожидаемый исход.
- **Альтернативы** — ошибки, ранний выход, побочные ветки.

В БД для тренажёров и сессий **`reference_code` / `payload` хранят только тело** функции `solve`; полный ES-модуль собирается через `TaskSolutionCode::assemble()`.

---

## Содержание

1. [App\Support](#appsupport)
2. [App\Services — решения и проверка](#appservices--решения-и-проверка)
3. [App\Services — автотесты и Vitest](#appservices--автотесты-и-vitest)
4. [App\Services — тренажёры](#appservices--тренажёры)
5. [App\Services — новости, пользователи, auth, соц.](#appservices--прочее)
6. [App\Actions](#appactions)
7. [App\Jobs](#appjobs)
8. [App\Models\Task (хелперы)](#appmodelstask-хелперы)
9. [HTTP-контроллеры](#http-контроллеры)

---

## App\Support

### `TaskSolutionCode::assemble(string $parameters, string $body): string`

**Описание:** Собирает полный ES-модуль для Vitest: `export function solve(params) {\n body \n}\n`.

**Вход:** список параметров (строка), тело функции.

**Выход:** строка модуля.

**Успех:** непустое тело после `trim` → корректный модуль.

**Альтернативы:** пустое тело → модуль с пустым телом (валидация обычно раньше).

---

### `TaskSolutionCode::normalizeBody(string $code, string $parameters): string`

**Описание:** Оставляет только тело; если передан полный модуль с `export function solve`, извлекает внутренность.

**Вход:** произвольный текст редактора, параметры (для сопоставления обёртки).

**Выход:** тело без обёртки.

**Успех:** тело или извлечённый фрагмент.

**Альтернативы:** если обёртка не распознана и есть `export function solve` → дальше сработает `ensureBodyOnly`.

---

### `TaskSolutionCode::ensureBodyOnly(string $body, string $errorField = 'reference_code'): void`

**Описание:** Запрещает объявление `export function solve` в редактируемом теле.

**Вход:** тело, имя поля для ошибки валидации.

**Выход:** `void`.

**Успех:** тело без объявления функции.

**Альтернативы:** `ValidationException` с сообщением о редактировании только тела.

---

### `TaskSolutionCode::normalizeParameters(?string $parameters): string`

**Описание:** Нормализует список параметров `solve` (trim, default `input`, проверка имён).

**Вход:** строка параметров или `null`.

**Выход:** строка вида `a, b`.

**Успех:** хотя бы один валидный идентификатор.

**Альтернативы:** `ValidationException` при пустом списке или невалидном имени.

---

### `TaskSolutionCode::openingLine` / `closingLine`

**Описание:** Строки UI-обёртки для редактора (`export function solve(...) {` и `}`).

**Вход:** параметры (для opening).

**Выход:** строка.

---

### `TaskFieldSanitizer::sanitize(array $data): array`

**Описание:** Нормализует поля тренажёра перед созданием/обновлением: параметры, body эталона, trim `sample_input`.

**Вход:** массив полей формы.

**Выход:** тот же массив с нормализованными ключами.

**Альтернативы:** `ValidationException` от `ensureBodyOnly` на эталоне.

---

## App\Services — решения и проверка

### `SolutionService::listForProfile(User $user): array`

**Описание:** Список опубликованных решений пользователя для профиля.

**Вход:** пользователь.

**Выход:** список структур `{ id, code, created_at, task_id, task_title }`.

---

### `SolutionService::findOrCreateSession(User $user, Task $task): SolutionSession`

**Описание:** Находит активную (`IN_PROGRESS`) сессию или создаёт новую.

**Вход:** пользователь, задача.

**Выход:** `SolutionSession`.

**Успех:** существующая или новая сессия.

**Альтернативы:** `ModelNotFoundException` если `ensureSolvable` не прошёл (не `APPROVED`, нет успешных автотестов, пустой `automated_test_code`).

---

### `SolutionService::submit(User $user, Task $task, string $code): void`

**Описание:** Сохраняет нормализованное тело, ставит `verification_status = pending`, диспатчит `VerifySolutionJob`.

**Вход:** пользователь, задача, текст из редактора.

**Выход:** `void`.

**Успех:** job в очереди, сессия с телом в `payload`.

**Альтернативы:** `ValidationException` если проверка уже идёт; `ModelNotFoundException` если тренажёр не решаемый; `ValidationException` от `ensureBodyOnly`.

---

### `SolutionService::applyVerificationResult(SolutionSession $session, SolutionVerificationResult $result): void`

**Описание:** Применяет результат Vitest (вызывается из `VerifySolutionJob`).

**Вход:** сессия, результат прогона.

**Выход:** `void`.

**Успех (passed):** транзакция: создаётся `Solution` с assembled `code`, сессия `FINISHED`, `verification_status = passed`, кеш для редиректа UI.

**Альтернативы (не passed):** сессия остаётся `IN_PROGRESS`; `verification_status = failed` или `error`; `verification_report` JSON для UI; `Solution` не создаётся.

**Альтернативы (сессия не IN_PROGRESS):** no-op.

---

### `SolutionService::finish(User $user, Task $task, ?string $code): void`

**Описание:** Закрывает активную сессию без создания `Solution` (пользователь ушёл с редактора).

**Вход:** пользователь, задача; если передан `$code` — сохраняется нормализованное тело в `payload`.

**Выход:** `void`.

**Успех:** `status = FINISHED`; `Solution` не создаётся.

**Альтернативы:** нет активной сессии → `ModelNotFoundException`; проверка идёт → `ValidationException`; тренажёр не решаемый → 404.

---

### `SolutionService::reset(User $user, Task $task): void`

**Описание:** Очищает редактор и сбрасывает поля проверки при активной сессии.

**Вход:** пользователь, задача.

**Выход:** `void`.

**Успех:** `payload = ''`, `verification_status = none`, отчёт очищен.

**Альтернативы:** те же, что у `finish`, кроме сохранения кода.

---

### `SolutionService::sessionPayloadForEditor(SolutionSession $session): array`

**Описание:** DTO сессии для Vue/Inertia poll.

**Выход:** `{ id, code, status, verification_status, verification_report?, verification_checked_at? }`.

---

### `SolutionService::optionalActiveSession(User $user, Task $task): ?SolutionSession`

**Описание:** Только чтение `IN_PROGRESS` сессии (poll не создаёт новую).

**Выход:** сессия или `null`.

---

### `SolutionService::takePublicationCelebration(User $user, Task $task): bool`

**Описание:** Одноразовый флаг «показать успех публикации» (кеш от job или недавний `FINISHED`+`passed` в БД).

**Выход:** `true` если нужно редиректить на вкладку «Решения» (флаг потребляется).

---

### `SolutionService::optionalActiveSession` / `sessionPayloadForEditor`

**Описание:** Активная сессия без создания новой (poll); DTO для Inertia/JSON.

---

### `SolutionVerificationService::verify(Task $task, string $solutionBody): SolutionVerificationResult`

**Описание:** Фасад: `local` или `isolated` runner по `config('task_tests.solution_runner')`; fallback на local без Docker в non-production.

**Вход:** задача, тело решения.

**Выход:** `SolutionVerificationResult`.

---

### `LocalVitestSolutionRunner::verify` / `IsolatedDockerVitestRunner::verify`

**Описание:** Материализуют sandbox, запускают Vitest (npx или `docker run`), парсят отчёт.

**Успех:** структурированный результат с тестами.

**Альтернативы:** `SolutionVerificationResult::error()` при таймауте, падении Docker, пустом отчёте.

---

### `SolutionVerificationResult` (конструктор / статические фабрики)

**Поля:** `passed`, `tests[]` (`name`, `status`, `message`), `summary`, `raw_log`, `isRunnerError`.

### `SolutionVerificationResult::fromParsed(array $parsed, ?string $rawLog): self`

**Вход:** массив от `VitestJsonReportParser`, сырой лог процесса.

**Выход:** DTO; summary дополняется первой строкой лога, если шаблонный; `raw_log` обрезается до 8000 символов.

### `SolutionVerificationResult::error(string $message): self`

**Выход:** `passed = false`, `isRunnerError = true`, без отдельных тест-кейсов.

### `SolutionVerificationResult::toReportArray(): array`

**Выход:** JSON для колонки `verification_report` в БД.

---

### `Contracts\SolutionVerificationRunner::verify`

**Описание:** Интерфейс для `LocalVitestSolutionRunner` и `IsolatedDockerVitestRunner`.

**Вход:** `Task`, тело решения.

**Выход:** `SolutionVerificationResult`.

---

### `SolutionVerificationService::verify(Task $task, string $solutionBody): SolutionVerificationResult`

**Вход:** задача (с `automated_test_code`), тело `solve`.

**Логика:** `TASK_SOLUTION_RUNNER` → isolated или local; если isolated без Docker в production → `error()`; в dev — warning + local.

**Выход:** результат прогона или инфраструктурная ошибка.

---

## App\Services — автотесты и Vitest

### `TaskTestGenerationService::scheduleForApproval`

**Описание:** Модерация: правки эталона/ответа, `markPending`, `GenerateTaskTestsJob(Approve)`.

**Альтернативы:** не pending заявка; уже pending генерация; пустой эталон → `ValidationException`.

---

### `TaskTestGenerationService::scheduleAdminPublish`

**Описание:** Админ-публикация CREATED задачи → job `AdminPublish`.

**Альтернативы:** пустой эталон; статус не `CREATED` → `InvalidArgumentException`.

---

### `TaskTestGenerationService::scheduleRegeneration`

**Описание:** Смена эталона у `APPROVED` → job `Regenerate`.

**Альтернативы:** не APPROVED → return; pending генерация → `ValidationException`.

---

### `TaskTestGenerationService::process`

**Описание:** Вызывается из job: AI → `automated_test_code`, прогон эталона `TaskTestRunner::runForTask`.

**Успех:** `handleSuccess` — тесты в БД, `test_generation_status = succeeded`, при Approve — публикация задачи.

**Альтернативы:** `handleFailure` — `failed`, очистка тестов, заявка остаётся на модерации (Approve).

---

### `TaskTestAiGenerator::generateForTask(Task $task): string`

**Описание:** Запрос к xAI, возврат текста Vitest-сьюта.

**Альтернативы:** исключения API → failure в `process`.

---

### `TaskTestRunner::runForTask` / `runReferenceAgainstTests`

**Описание:** Локальный Vitest в sandbox для **доверенного** эталона.

**Вход:** задача + код тестов, либо уже собранный модуль + тесты.

**Выход:** `TaskTestRunResult` (`passed` / сообщение об ошибке).

---

### `TaskTestSandbox::create(string $solutionModule, string $testCode): string`

**Вход:** полный модуль `export function solve…`, текст `solution.test.ts`.

**Выход:** абсолютный путь к sandbox.

**Альтернативы:** пустой модуль или тесты → `InvalidArgumentException`.

### `TaskTestSandbox::delete(string $sandbox): void`

**Описание:** Удаляет каталог sandbox после прогона.

### `TaskTestSandbox::dockerBindMountPath(string $absoluteSandboxPath): string`

**Вход:** путь внутри контейнера queue/app.

**Выход:** путь на хосте (`host_project_root` + относительный от `base_path`), иначе исходный путь.

---

### `TaskTestSandbox::localVitestConfig` / `isolatedVitestConfig`

**Описание:** Текст `vitest.config` для local (alias vitest из repo) и isolated (образ runner).

---

### `VitestJsonReportParser::parse(?string $json, string $fallbackOutput): array`

**Описание:** Разбор JSON Vitest → `{ passed, tests[], summary }`.

**Альтернативы:** пустой JSON → текст из fallback; ошибки файла/синтаксиса в `testResults[].message`.

---

### `TaskTestRunResult::success(): self`

**Выход:** `{ passed: true, error: null }`.

### `TaskTestRunResult::failure(string $message): self`

**Выход:** `{ passed: false, error: message }` — используется при неуспешном прогоне эталона.

---

## App\Services — тренажёры (`TaskService`)

### `topTasksSince(Carbon $since): array`

**Описание:** Тренажёры для главной (активность/лайки с даты).

**Вход:** нижняя граница времени.

**Выход:** список DTO для карточек.

### `listApprovedForIndex(string $sort, string $search, ?User $user): array`

**Описание:** Каталог только `APPROVED`, поиск и сортировка, флаг лайка для авторизованного.

### `showApprovedPayload(Task $task, ?User $user, CommentaryService $comments, string $tab): array`

**Описание:** Полная карточка: условие, эталон (body), решения, комментарии (дерево), лайки.

**Альтернативы:** не APPROVED → abort 404.

### `solveTaskPayload(Task $task): array`

**Описание:** Метаданные редактора: title, content, parameters, `openingLine`/`closingLine`, sample I/O.

### `userApplications(User $user): array`

**Описание:** Заявки пользователя (`CREATED` / отклонённые и т.д.) для личного кабинета.

### `listForAdmin(?TaskStatus $status): array`

**Описание:** Список тренажёров в админке с фильтром статуса.

### `parseAdminStatusFilter(string $value): ?TaskStatus`

**Описание:** Разбор query-параметра; невалидное значение → `null` (все статусы).

### `listPendingApplicationsForAdmin(): array` / `listPendingApplicationsForModerator(User $moderator): array`

**Описание:** Очередь заявок на модерацию (админ — все, модератор — по правилам роли).

### `ensureUserCanModerateApplication(Task $task, User $user): void`

**Альтернативы:** нет прав или не заявка → 403/404.

### `ensurePendingApplication(Task $task): void`

**Альтернативы:** статус не `CREATED` → 404.

---

## App\Services — аутентификация (`AuthService`)

### `login(Request $request, string $identifier, string $password, bool $remember): void`

**Вход:** email или login, пароль, «запомнить».

**Успех:** активная сессия Laravel.

**Альтернативы:** rate limit (5 попыток) → throttle; неверный пароль → `auth.failed`; `is_blocked` → logout + сообщение.

### `register(string $login, string $email, string $password): User`

**Успех:** пользователь с ролью `User` (пароль хешируется на модели).

### `logout(Request $request): void`

**Результат:** logout, invalidate session, новый CSRF-токен.

---

## App\Services — пользователи (`UserService`)

### `listForAdmin(...)` 

**Вход:** поиск, фильтр blocked, сортировка.

**Выход:** список пользователей для админ-таблицы.

### `updateFromAdmin(User $user, array $data): void`

**Описание:** Роль, блокировка, контакты из админ-формы.

### `parseBlockedFilter(string $value): ?bool`

**Выход:** `true`/`false`/`null` для фильтра.

### `updateProfile(User $user, array $data): void`

**Описание:** login, email, отображаемые поля.

### `updatePassword(User $user, string $password): void`

### `deleteAccount(User $user, Request $request): void`

**Описание:** Удаление учётки и завершение сессии.

---

## App\Services — новости (`NewsService`)

### `latestForHome(int $limit = 3): array`

**Описание:** Последние опубликованные новости на главную.

### `listForIndex(string $sort, string $search, ?User $user): array`

**Описание:** Публичный список с лайками.

### `showPayload(News $news, ?User $user, CommentaryService $comments): array`

**Описание:** Карточка новости + дерево комментариев.

### `listForAdmin(?NewsStatus $status, string $search, string $sort): array`

### `parseAdminStatusFilter(string $value): ?NewsStatus`

### `ensurePubliclyVisible(News $news, ?User $user): void`

**Альтернативы:** черновик/архив для гостя → 404; автор/админ может видеть.

### `storeImage(UploadedFile $file): string`

**Выход:** относительный путь в storage.

### `deleteImage(?string $path): void`

### `normalizeSort` / `normalizeSearch`

**Описание:** Белый список сортировок и trim поиска.

---

## App\Services — комментарии и лайки

### `CommentaryService::store(Model $commentable, User $user, string $content, ?string $parentId): Commentary`

**Успех:** новый комментарий (корневой или ответ).

### `CommentaryService::flatFor` / `treeFor`

**Выход:** коллекция или вложенное дерево с флагами прав/лайков для UI.

### `LikeService::toggle(Model $likeable, User $user): void`

**Успех:** создан лайк; альтернатива — удалён существующий (toggle).

### `LikeService::ensureTaskIsApproved` / `ensureSolutionIsPublic`

**Альтернативы:** `abort(404)` если тренажёр не опубликован.

---

## App\Actions

### `CreateTaskAction::execute(User $author, array $fields, TaskStatus $status): Task`

**Вход:** поля формы (title, description, content, reference_code body, function_parameters, sample_input, answer), целевой статус (`CREATED` для заявки).

**Выход:** модель `Task`.

**Альтернативы:** `InvalidArgumentException` на типах; `ValidationException` от sanitizer.

### `UpdateTaskAction::execute(Task $task, array $data): void`

**Описание:** Частичное обновление полей с санитизацией.

### `ApproveTaskApplicationAction::execute(Task $task, array $edits): void`

**Вход:** опциональные `reference_code`, `answer` от модератора.

**Результат:** `scheduleForApproval` (job генерации тестов).

### `RejectTaskApplicationAction::execute(Task $task): void`

**Успех:** статус отклонённой заявки.

**Альтернативы:** не `CREATED` → `ModelNotFoundException`.

### `ArchiveTaskAction::execute(Task $task): void`

**Результат:** `status = ARCHIVED`.

### `CreateNewsAction::execute(User $author, string $title, string $content, NewsStatus $status, ?UploadedFile $image): News`

### `UpdateNewsAction::execute(News $news, string $title, string $content, NewsStatus $status, ?UploadedFile $image, bool $removeImage): void`

### `ArchiveNewsAction::execute(News $news): void`

**Результат:** `status = ARCHIVED`.

---

## App\Jobs

### `VerifySolutionJob`

**Вход:** `sessionId`, `overlapKey` (user:task).

**Описание:** `WithoutOverlapping`, таймаут 120s; `verification_status = running`; `SolutionVerificationService::verify`; `applyVerificationResult`.

**Успех:** опубликованное решение или отчёт на сессии.

**Альтернативы:** сессия удалена / не IN_PROGRESS → выход; повтор при сбое (tries=2).

---

### `GenerateTaskTestsJob::handle`

**Вход (конструктор):** `taskId`, `TaskTestGenerationIntent` (`Approve`, `AdminPublish`, `Regenerate`).

**Параметры очереди:** `tries = 3`, `timeout = 120`, middleware `WithoutOverlapping(taskId)`.

**Описание:** загружает `Task`; если удалён — выход; иначе `TaskTestGenerationService::process($task, $intent, $ai, $runner)`.

**Успех:** `automated_test_code` сохранён, эталон прошёл Vitest, `test_generation_status = succeeded`; для `Approve` — `APPROVED`; для `AdminPublish` — публикация CREATED→APPROVED.

**Альтернативы:** AI или Vitest fail → `failed`, текст в `test_generation_error`, тесты очищены, заявка не публикуется автоматически.

---

### `VerifySolutionJob::handle`

**Дополнительно:** теги `solution-verify`, `session:{id}`; перед verify выставляет `verification_status = Running`; логирует итог в `Log::info`.

---

## App\Models\Task (хелперы)

| Метод | Выход | Назначение |
|--------|--------|------------|
| `status()` | `TaskStatus` | Статус тренажёра |
| `testGenerationStatus()` | enum | none/pending/succeeded/failed |
| `isTestGenerationPending()` | bool | Очередь генерации |
| `functionParameters()` | string | Нормализованные параметры solve |
| `referenceBody()` | string | Тело эталона |
| `assembledReferenceCode()` | string | Модуль для Vitest |

---

## HTTP-контроллеры

Контроллеры тонкие: валидация FormRequest, вызов сервиса/Action, Inertia/redirect/JSON.

### `Auth\SessionController`

| Метод | Вход | Выход | Альтернативы |
|--------|------|--------|--------------|
| `create` | — | Inertia login | — |
| `store(LoginRequest)` | identifier, password, remember | redirect intended | Validation от AuthService |
| `destroy` | Request | redirect login | — |

### `Auth\RegisteredUserController`

| `store(RegisterRequest)` | login, email, password | redirect | unique validation на форме |

### `HomeController::index`

**Выход:** Inertia home — `NewsService::latestForHome`, `TaskService::topTasksSince`.

### `TaskController`

| `index(Request)` | sort, search query | Inertia tasks/index |
| `show(Request, Task)` | tab query | Inertia tasks/show; `showApprovedPayload` |

### `Tasks\SolveController`

| Метод | Вход | Выход | Альтернативы |
|--------|------|--------|--------------|
| `show` | Task | Inertia Solve или redirect на solutions tab | 403 гость; celebration redirect |
| `poll` | Task | JSON session или redirect+toast | 403 |
| `submit` | code | redirect solve + info toast | validation; verifying |
| `finish` | optional code | redirect task show | — |
| `reset` | Task | back + toast | 403 |

### `TaskApplicationController`

| `index` | — | Inertia список заявок |
| `create` | — | форма |
| `store` | TaskRequest fields | redirect; `CreateTaskAction` + `CREATED` |

### `TaskApplicationModerationController` / `Admin\TaskApplicationController`

| `index` / `applications` | — | список pending |
| `show` | Task | карточка заявки |
| `approve` | edits | redirect; `ApproveTaskApplicationAction` |
| `reject` | Task | `RejectTaskApplicationAction` |

### `Admin\TaskController`

| `create` / `store` | TaskRequest | форма / redirect; создать + `scheduleAdminPublish` |
| `edit` / `update` | UpdateTaskRequest | форма / redirect; при смене reference — `scheduleRegeneration` |
| `destroy` | Task | `ArchiveTaskAction` |

### `Admin\NewsController`

CRUD: `CreateNewsAction`, `UpdateNewsAction`, `ArchiveNewsAction` на destroy.

### `Admin\DashboardController`

| `news` / `tasks` / `applications` / `users` | Request filters | Inertia разделы админки |

### `Admin\UserController`

| `edit` / `update` | UpdateUserRequest | `UserService::updateFromAdmin` |

### `NewsController`

| `index` / `show` | sort, search | `NewsService` + `ensurePubliclyVisible` |

### Лайки и комментарии

| Контроллер | Действие |
|-------------|----------|
| `Tasks\LikeController` | `ensureTaskIsApproved` + `toggle` |
| `Tasks\SolutionLikeController` | `ensureSolutionIsPublic` + `toggle` |
| `News\LikeController` | `toggle` на News |
| `Commentary\LikeController` | `toggle` на Commentary |
| `Tasks\CommentaryController`, `News\CommentaryController`, `Tasks\SolutionCommentaryController` | `CommentaryService::store` |

### Настройки

| `Settings\AccountController::show` | Inertia профиль |
| `Settings\ProfileController::update` | `UserService::updateProfile` |
| `Settings\SecurityController::update` | `UserService::updatePassword` |
| `UserSolutionsController::index` | `SolutionService::listForProfile` |

---

## Потоки (сводка)

```mermaid
sequenceDiagram
    participant U as Пользователь
    participant S as SolveController
    participant Q as Queue
    participant V as VerifySolutionJob

    U->>S: POST submit
    S->>S: SolutionService::submit
    S-->>U: redirect solve (pending)
    loop poll
        U->>S: GET solve/poll
    end
    Q->>V: VerifySolutionJob
    V->>V: verify + applyVerificationResult
    U->>S: GET solve/poll
    S-->>U: JSON redirect + toast
```

---

## Связанные файлы конфигурации

| Ключ | Назначение |
|------|------------|
| `TASK_SOLUTION_RUNNER` | `local` / `isolated` |
| `TASK_TEST_HOST_PROJECT_ROOT` | путь репозитория на хосте для Docker |
| `task_tests.sandbox.path` | по умолчанию `var/task-test-sandbox` |
| `QUEUE_CONNECTION` | для прода — `database` + сервис `queue` |

---

*Документ сгенерирован по состоянию кодовой базы PlexorBG. При добавлении сервисов обновляйте соответствующие разделы.*