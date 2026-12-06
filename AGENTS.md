# AGENTS.md

## Project

`danilovl/scheduler-ui-bundle` is a Symfony bundle with a dashboard (Vue 3 SPA) and a JSON API for [Symfony Scheduler](https://symfony.com/doc/current/scheduler.html).

Features:
- Lists every schedule (services tagged `scheduler.schedule_provider`) and its recurring messages: trigger, message fields, transport `scheduler_<name>`, next run dates, last run, state.
- Run history recorded from Messenger worker events of the scheduler transports, stored in a PSR-6 cache pool.
- Manual run ("Run now"): `sync` (handlers in the web request) or `async` (message bus).
- Overdue detection and worker heartbeat per scheduler transport.
- Pause / resume of a task (`TaskPauseStorage`): the worker skips scheduled runs of a paused task, recorded as `skipped`.
- Task statistics from the history (`TaskStatsCalculator` → `TaskStats` in `TaskView::$stats`).
- Activity endpoint: recent runs of all tasks and upcoming runs in a time window (`ScheduleOverviewProvider::getActivity()`).
- Console command `danilovl:scheduler-ui:list`.

Requirements: PHP 8.5+, Symfony 8.0+ (`framework-bundle`, `twig-bundle`, `messenger`, `scheduler`, `security-csrf`, `asset`, `clock`), `symfony/security-bundle` for `required_role`.

## Commands

```bash
composer tests            # vendor/bin/phpunit tests/Suite
composer phpstan          # level 9, includes the app.* rules of danilovl/phpstan-rules
composer cs-fixer         # fix code style
composer cs-fixer-check   # dry run (used in CI)
```

Frontend (Node in docker, there is no Node on the host):

```bash
docker compose run --rm node npm install
docker compose run --rm node npm run lint
docker compose run --rm node npm run type-check
docker compose run --rm node npm run build   # writes src/Resources/public/build, commit it
```

## Structure

```
src/
  Action/Api/           invokable actions returning JsonResponse (config, schedules, history, run, clear history)
  Command/              ListCommand (danilovl:scheduler-ui:list)
  Controller/           DashboardController (danilovl_scheduler_ui_index), Api/SchedulerUiController (danilovl_scheduler_ui_api_*)
  DependencyInjection/  Configuration, SchedulerUiExtension, Compiler/ScheduleProviderPass
  DTO/                  views returned by the API (ScheduleView, TaskView, TriggerView, MessageView, RunRecord, WorkerView...)
  Enum/                 RunMode, RunSource, RunStatus, TaskState, TriggerType, WorkerState
  EventListener/        RequiredRoleRequestListener, SameOriginRequestListener
  EventSubscriber/      SchedulerRunSubscriber (worker events -> history, heartbeats)
  Exception/            TaskNotFoundException
  Messenger/            ManualRunStamp
  Resources/config/     services.yaml, routing.yaml
  Resources/views/      dashboard/index.html.twig
  Resources/public/     build (pre-built assets, committed)
  Service/              ConfigurationProvider, ScheduleRegistry, ScheduleOverviewProvider, ManualRunner,
                        RunHistoryStorage, WorkerHeartbeatStorage, CsrfTokenChecker
  Twig/                 SchedulerUiExtension (danilovl_scheduler_ui_assets())
  Util/                 static helpers: TriggerDescriber, MessageDescriber, NextRunCalculator, ClassNameHelper
  SchedulerUiBundle.php
assets/                 Vue 3 + Pinia + TypeScript SPA (Encore entry scheduler_ui)
  components/           Header/, Schedule/, UI/
  i18n/                 one file per locale (en.ts is the source of keys)
  stores/               useSchedulerStore, useToastStore, useModalStore
  utils/                cron humanizer, trigger and date formatting
tests/
  Suite/                tests only
    Unit/               mirrors src/, no kernel
    Integration/        boots Support/Kernel/TestKernel, HTTP through KernelBrowser
  Support/              helper code only
    Kernel/TestKernel.php
    TestCase/           KernelTestCase, WebTestCase
    Mock/               schedules (#[AsSchedule], #[AsPeriodicTask]), messages, handlers
```

## Architecture

- Bundle options (`danilovl_scheduler_ui`) go to `ConfigurationProvider` (registered in the extension, not autowired from config):
  - `required_role` (`ROLE_ADMIN`, null disables), `api_prefix` (`/danilovl/scheduler-ui/api`, parameter `danilovl_scheduler_ui.api_prefix`)
  - `cache_pool` (`cache.app`), `history_size` (20), `allow_manual_run` (true), `allow_pause` (true), `run_mode` (`sync`|`async`), `message_bus` (`messenger.default_bus`)
  - `refresh_interval` (30), `next_runs_count` (5), `overdue_tolerance` (60), `worker_timeout` (120)
- `ScheduleProviderPass` collects `scheduler.schedule_provider` tags into a service locator for `ScheduleRegistry`. It runs after `AddScheduleMessengerPass` (BEFORE_OPTIMIZATION, priority -16), so the schedules built from `#[AsCronTask]`/`#[AsPeriodicTask]` are included.
- The task id is `RecurringMessage::getId()`, the same id as `MessageContext::$id` in `ScheduledStamp`, so worker runs and UI tasks match.
- Triggers are stateful (`PeriodicalTrigger` remembers its first run date). `ScheduleOverviewProvider` first asks the trigger for the run after the last scheduled run (overdue check), which also anchors periodic triggers, then calculates the next runs from now. Do not reorder these calls.
- History records are DTOs serialized with `toArray()`/`fromArray()` into the cache pool, newest first, limited by `history_size`. Saving a record with an existing id replaces it (running -> success/failed, queued -> success/failed).
- `ManualRunner`:
  - `sync`: `ReceivedStamp('scheduler_<name>')` + `ScheduledStamp` + `ManualRunStamp`, handlers run in the request, `RedispatchMessage` is unwrapped;
  - `async`: `ManualRunStamp` only; `SentStamp` in the result -> `queued`, otherwise handled inline -> `success`.
- Pause: `PauseTaskAction` (POST pause / DELETE resume, CSRF) writes `TaskPause` to the cache pool. `SchedulerRunSubscriber::onMessageReceived()` calls `shouldHandle(false)` for a scheduled (not manual) message of a paused task and saves a `skipped` record; `SchedulerTransport` ignores ack/reject, so nothing is retried. A paused task gets `TaskState::Paused` (after `Error` and `Running`) and is never overdue.
- Interrupted runs: worker records keep the worker `pid`. On `WorkerStartedEvent` `RunInterrupter::interruptOrphaned()` marks `running` records of the transport as `interrupted` when their pid is not the current one and the process is gone (`Util/ProcessChecker`: `posix_kill($pid, 0)`, then `/proc`, unknown = alive). `ScheduleOverviewProvider` reports a `running` last run as `TaskState::Stalled` (`TaskView::$stalled`) when the transport worker stopped after the run started or restarted with another pid; `Running` (real) > `Paused` > `Stalled`. Manual fix: `POST .../history/{run}/interrupt` (only `running`/`queued`, 409 otherwise) and `DELETE .../history/{run}`; buttons in the run history and in the task row of a stalled task. `interrupted` counts as a failure in the stats.
- Activity: `GET /activity?hours=&limit=` merges the histories of all tasks (newest first) and lists the runs of the next `hours` (1–168) per task (max 200 per task, 1000 in total, `upcomingTruncated`). Paused tasks have no upcoming runs. Triggers are anchored the same way as in the overview (`anchorTrigger()`).
- Frontend state: tab (`tasks`/`activity`/`upcoming`), search, status, schedule, view (`grouped`/`table` — by task or by time on Activity and Upcoming; the Tasks tab has one view grouped by schedule), sort and the activity period are kept in the query string (`utils/urlState.ts`); the view also in `localStorage`, collapsed schedules in `localStorage` (`danilovl.scheduler_ui.collapsed`).
- Design: neutral grey palette, one accent color, status colors only for problems (failed, overdue) and small dots; system fonts, no external requests. CSS variables are in `assets/style/app.css` (`:root` and `.dark`).
- Security: `RequiredRoleRequestListener` for all `danilovl_scheduler_ui_*` routes; `SameOriginRequestListener` for unsafe methods; `CsrfTokenChecker` (`X-CSRF-Token`, id `danilovl_scheduler_ui`) in mutating actions.
- The dashboard page passes `data-api-prefix` (generated from the config route, works with import prefixes), `data-csrf-token` and `data-config` to the SPA.
- Assets: Encore writes to `src/Resources/public/build` with public path `/bundles/schedulerui/build/`. The build is committed so `composer require` + `assets:install` is enough. `ts-loader` runs with `transpileOnly`, types are checked by `npm run type-check` (`vue-tsc`).

## Code style

- PHP 8.5+. Every file starts with `<?php declare(strict_types=1);` on one line.
- Strict types for all properties, parameters and return types; typed constants (`private const int LIMIT = 15;`).
- `readonly class` for services, actions, controllers and DTOs, with constructor promotion.
- Group imports from one namespace: `use Symfony\Component\HttpFoundation\{Request, Response};`. Global classes are imported via `use`.
- `new` without empty parentheses: `new ArrayAdapter`.
- `static fn` only for short one-line expressions without `$this`.
- Named arguments where they make multi-parameter calls easier to read.
- No array shapes `array{...}` in `src`: pass structured data as DTOs. Data provider rows in tests are allowed.
- No code comments.
- Conditions, array keys and call arguments follow the `app.*` rules of `danilovl/phpstan-rules` (`app.callInCondition`, `app.computedArrayKey`, `app.sprintfArgument`, `app.newArgument`, `app.callChainArgument`, `app.nestedArrayFunction`, `app.singleParameterConstructor`, `app.testMethodOrder`, `app.testMethodName`).
- PSR-12 and `.php-cs-fixer.dist.php`.
- PHPStan level 9. Fix errors in code. Never add baseline entries or `ignoreErrors` without explicit user confirmation.
- Frontend: `<script setup lang="ts">`, Prettier/ESLint config from `eslint.config.js` (no semicolons, single quotes, arrow functions with a body), all texts through `useI18n()`; a new key goes to all locale files.

## Tests

- `tests/Suite` contains only tests and `tests/Support` only helper code. The structure of `tests/Suite/Unit` mirrors `src/`.
- Unit tests: `PHPUnit\Framework\TestCase`, no kernel, `ArrayAdapter` and `MockClock` instead of real services.
- Integration tests boot `Support/Kernel/TestKernel` (framework, twig, security with in-memory users `admin`/`user`, `MockClock` at `2026-06-15 12:00:00` UTC, filesystem `cache.app`). `WebTestCase::fetchCsrfToken()` reads the token from the dashboard page.
- Method order in a test class: properties, `setUp`/`tearDown`, tests, data providers, helpers.
- Test name: 3–5 words, max 40 characters including `test`. Data provider name: `provide<Test>Cases`.
- Assertions are called via `$this->`.
- No external services. Filesystem only in temporary directories.
- Run the checks once at the end of a task: `composer tests`, `composer phpstan`, `composer cs-fixer-check`, and the npm lint/type-check/build when assets changed.
