[![phpunit](https://github.com/danilovl/scheduler-ui-bundle/actions/workflows/phpunit.yml/badge.svg)](https://github.com/danilovl/scheduler-ui-bundle/actions/workflows/phpunit.yml)
[![downloads](https://img.shields.io/packagist/dt/danilovl/scheduler-ui-bundle)](https://packagist.org/packages/danilovl/scheduler-ui-bundle)
[![latest Stable Version](https://img.shields.io/packagist/v/danilovl/scheduler-ui-bundle)](https://packagist.org/packages/danilovl/scheduler-ui-bundle)
[![license](https://img.shields.io/packagist/l/danilovl/scheduler-ui-bundle)](https://packagist.org/packages/danilovl/scheduler-ui-bundle)

# SchedulerUiBundle

This Symfony bundle provides a dashboard and a JSON API for [Symfony Scheduler](https://symfony.com/doc/current/scheduler.html).
It lists every schedule and its recurring messages, shows when each task runs next, keeps a history of the runs
and lets you start a task manually with one click.

It complements [danilovl/web-command-bundle](https://github.com/danilovl/web-command-bundle): web-command runs console commands
from the browser, scheduler-ui shows and runs the tasks of your schedules.

## Requirements

- PHP 8.5+
- Symfony 8.0+ (`framework-bundle`, `twig-bundle`, `messenger`, `scheduler`, `security-csrf`)
- `symfony/security-bundle` for the `required_role` option
- `dragonmantank/cron-expression` if you use cron triggers

## Features

- **All schedules in one place**: every service tagged `scheduler.schedule_provider` (`#[AsSchedule]` providers and the schedules built from `#[AsCronTask]` / `#[AsPeriodicTask]`).
- **Human readable triggers**: cron expressions (`0 3 * * *` → "Every day at 03:00"), periodic intervals, jitter, excluded time windows, callback triggers, time zones.
- **Message preview**: message class, a short dump of its fields, envelope stamps and redispatch transports.
- **Next run with a live countdown** and a preview of the next N run dates.
- **Last run and run history**: date, duration, status (success / failed / running / queued), error message, source (scheduler or manual). The history is recorded from the Messenger worker events of the `scheduler_<name>` transports and stored in a PSR-6 cache pool.
- **Run now**: dispatches the message synchronously through its handlers (`sync`) or on the message bus (`async`), with a confirmation dialog and a toast with the result. Manual runs are written to the history with source `manual`.
- **Pause and resume**: a paused task stays in the schedule, but the worker skips its scheduled runs (`skipped` in the history) until it is resumed. Manual runs still work. The pause is stored in the same cache pool.
- **Task statistics**: success rate, average and longest duration, a strip of the recent runs and the last failure with its exception class and message, calculated from the recorded history.
- **Activity**: the recent runs of all tasks in one list (filter by status) and the upcoming runs of the next 6 hours to 7 days on a timeline and in a list.
- **Overdue detection**: a task whose expected run date passed without a recorded run is marked as overdue, with a hint how to start the worker.
- **Worker heartbeat**: shows whether a worker consumes `scheduler_<name>` (running, stale, stopped, unknown), with its PID and last heartbeat.
- **Schedule options**: stateful, lock and "process only last missed run" flags.
- **Search, status filters, schedule filter, sorting** (status, name, next run, last run, duration, success rate) Tasks are grouped by schedule; a schedule can be collapsed (remembered in the browser), its header shows problem counts and the next run. Tab, filters and sorting are kept in the URL, so a link opens the same state.
- **Auto refresh** with a countdown ring, paused while the tab is hidden; the page also refreshes right after a task was due.
- **Keyboard friendly**: `1` `2` `3` tabs, `/` search, `R` refresh, `G` view on Activity / Upcoming, `T` theme, `?` shortcuts, `Esc` close / clear, `Enter` confirm.
- **Neutral design**: grey palette with color only for problems (failed, overdue), system fonts, no external requests.
- **Dark & Light modes**: follows the system preference or a manual toggle.
- **Multilingual**: English, Russian, Chinese, Hindi, Spanish, French, Arabic (RTL), Portuguese, Japanese, German.
- **Responsive**: table on desktop, cards on phones.
- **Secure by default**: `ROLE_ADMIN` is required, mutating requests need a CSRF token and are rejected when they come from another origin.
- **Console command** `danilovl:scheduler-ui:list`.

## Screenshots

![Dashboard](/readme/dashboard.png?raw=true "Dashboard")

![Task details](/readme/task-details.png?raw=true "Task details and run history")

![Run now](/readme/run-now.png?raw=true "Run now confirmation")

![Activity](/readme/activity.png?raw=true "Recent runs of all tasks")

![Upcoming](/readme/upcoming.png?raw=true "Upcoming runs timeline")

![Dark mode](/readme/dashboard-dark-mode.png?raw=true "Dark mode")

![Mobile](/readme/mobile.png?raw=true "Mobile")

## Installation

1. Install the package via Composer:

```bash
composer require danilovl/scheduler-ui-bundle
```

2. Register the bundle in `config/bundles.php` (if not done automatically):

```php
return [
    // ...
    Danilovl\SchedulerUiBundle\SchedulerUiBundle::class => ['all' => true],
];
```

3. Install the bundle assets (they are pre-built and shipped with the package):

```bash
php bin/console assets:install
```

4. Include the routes in `config/routes.yaml`:

```yaml
_danilovl_scheduler_ui:
    resource: "@SchedulerUiBundle/Resources/config/routing.yaml"
```

The routes can be imported with a `prefix` (for example `/admin`), the dashboard finds its API automatically.

5. Make sure the scheduler workers are running:

```bash
php bin/console messenger:consume scheduler_default
```

The dashboard is available at `/danilovl/scheduler-ui` (route `danilovl_scheduler_ui_index`).

## Configuration

Create a configuration file `config/packages/danilovl_scheduler_ui.yaml`.

### Full Configuration Reference

```yaml
danilovl_scheduler_ui:
    # Role required to open the dashboard and the API.
    # null disables the check (then protect the routes with access_control).
    required_role: 'ROLE_ADMIN'
    # Prefix of the API routes.
    api_prefix: '/danilovl/scheduler-ui/api'
    # PSR-6 cache pool that stores the run history and worker heartbeats.
    # It must be shared by the web server and the workers (not an array adapter).
    cache_pool: 'cache.app'
    # How many runs are kept per task (1-500).
    history_size: 20
    # Show the "Run now" button and allow the run endpoint.
    allow_manual_run: true
    # Show the "Pause" button: a paused task is skipped by the worker until it is resumed.
    allow_pause: true
    # sync: handle the message in the web request by its handlers.
    # async: dispatch it on the message bus (queued when it is routed to a transport).
    run_mode: 'sync'
    # Message bus used for manual runs.
    message_bus: 'messenger.default_bus'
    # Auto refresh interval of the dashboard in seconds, 0 disables it.
    refresh_interval: 30
    # How many upcoming run dates are previewed per task (1-50).
    next_runs_count: 5
    # Seconds after the expected run date before a task is marked as overdue.
    overdue_tolerance: 60
    # Seconds without a heartbeat after which a worker is considered stale.
    worker_timeout: 120
```

### Real-world Configuration Example

```yaml
framework:
    cache:
        pools:
            cache.scheduler_ui:
                adapter: cache.adapter.redis

danilovl_scheduler_ui:
    required_role: 'ROLE_SUPER_ADMIN'
    cache_pool: 'cache.scheduler_ui'
    history_size: 50
    run_mode: 'async'
    refresh_interval: 15
```

### Security

- The `required_role` is checked on every route of the bundle (`danilovl_scheduler_ui_*`). Without `symfony/security-bundle` set it to `null` and protect the path with your own firewall / `access_control`.
- `POST` and `DELETE` requests require the CSRF token `danilovl_scheduler_ui` in the `X-CSRF-Token` header. The token is rendered into the dashboard page, so the framework CSRF protection (`framework.csrf_protection`, enabled with sessions) must be on.
- Requests with a foreign `Origin` or `Sec-Fetch-Site: cross-site` are rejected.

## How it works

### Run history

`SchedulerRunSubscriber` listens to the Messenger worker events:

- a message received from a `scheduler_<name>` transport with a `ScheduledStamp` is saved as `running`, then as `success` or `failed` with its duration and error;
- `WorkerStartedEvent` / `WorkerRunningEvent` / `WorkerStoppedEvent` of the scheduler transports write a heartbeat (at most every 10 seconds).

Workers that were started before the bundle was installed do not write anything until they are restarted (`php bin/console messenger:stop-workers`).

### Manual run

| Mode | What happens | History |
|---|---|---|
| `sync` | The message is dispatched with `ReceivedStamp('scheduler_<name>')` and `ScheduledStamp`, so its handlers run immediately in the web request. A `RedispatchMessage` is unwrapped and its message is handled directly. | `success` or `failed` with duration and error |
| `async` | The message is dispatched on the bus with a `ManualRunStamp`. When it is routed to a transport it is `queued`, the worker that consumes it updates the same record. When it has no routing it is handled immediately. | `queued` → `success` / `failed` |

### Pause

`POST .../pause` stores a pause for the task in the cache pool, `DELETE .../pause` removes it.
When the worker receives a scheduled message of a paused task, `SchedulerRunSubscriber` calls `WorkerMessageReceivedEvent::shouldHandle(false)`: the handlers are not called and the run is recorded as `skipped`.
The scheduler transport ignores acknowledgements, so the skipped message is not retried, the next run comes at its normal time.
A paused task is never overdue. Manual runs are not affected.

### Next run and overdue

The next run dates are calculated with the trigger of the recurring message (`TriggerInterface::getNextRunDate()`).
Periodic triggers without a `from` date are anchored to the last scheduled run (or to the start of the worker), like the scheduler does.
A task is overdue when the run that should follow its last scheduled run is older than `overdue_tolerance`.

## Console Command

```bash
php bin/console danilovl:scheduler-ui:list
php bin/console danilovl:scheduler-ui:list --schedule=default
```

Prints a table per schedule with the task id, message, trigger, state, next run and last run.

## API Endpoints

All API endpoints are prefixed with `/danilovl/scheduler-ui/api` (option `api_prefix`).

| Route name | Method and path | Description |
|---|---|---|
| `danilovl_scheduler_ui_api_config` | `GET /config` | UI configuration |
| `danilovl_scheduler_ui_api_schedules` | `GET /schedules` | Schedules, tasks, triggers, next runs, last run, worker state |
| `danilovl_scheduler_ui_api_history` | `GET /schedules/{schedule}/tasks/{task}/history` | Run history of a task |
| `danilovl_scheduler_ui_api_history_clear` | `DELETE /schedules/{schedule}/tasks/{task}/history` | Clear the run history (CSRF) |
| `danilovl_scheduler_ui_api_run` | `POST /schedules/{schedule}/tasks/{task}/run` | Run the task now (CSRF) |
| `danilovl_scheduler_ui_api_pause` | `POST /schedules/{schedule}/tasks/{task}/pause` | Pause the task (CSRF) |
| `danilovl_scheduler_ui_api_resume` | `DELETE /schedules/{schedule}/tasks/{task}/pause` | Resume the task (CSRF) |
| `danilovl_scheduler_ui_api_activity` | `GET /activity?hours=24&limit=100` | Recent runs of all tasks and upcoming runs for 1–168 hours |

Errors are returned as `{"message": "<key>"}`: `invalidCsrfToken`, `manualRunDisabled`, `taskNotFound`, `scheduleNotFound`, `crossSiteRequest`.

Example of a task in `GET /schedules`:

```json
{
    "id": "02dc914d",
    "scheduleName": "default",
    "title": "ReportMessage",
    "trigger": {
        "type": "cron",
        "description": "0 3 * * *",
        "expression": "0 3 * * *",
        "intervalSeconds": null,
        "jitterSeconds": null,
        "timezone": null,
        "decorators": []
    },
    "state": "ok",
    "messages": [
        {
            "class": "App\\Message\\ReportMessage",
            "shortClass": "ReportMessage",
            "fields": [{"name": "days", "value": "3", "type": "int"}]
        }
    ],
    "nextRunAt": "2026-06-16T03:00:00.000+00:00",
    "nextRuns": ["2026-06-16T03:00:00.000+00:00", "2026-06-17T03:00:00.000+00:00"],
    "overdue": false,
    "lastRun": {
        "status": "success",
        "source": "scheduler",
        "startedAt": "2026-06-15T03:00:00.120+00:00",
        "durationMs": 245.5,
        "error": null
    }
}
```

## Development (Assets)

The bundle's assets are pre-built in `src/Resources/public/build`. To customize the frontend (Vue 3, Pinia, TypeScript, Webpack Encore):

```bash
docker compose run --rm node npm install
docker compose run --rm node npm run lint
docker compose run --rm node npm run type-check
docker compose run --rm node npm run build
```

## Tests

```bash
composer tests
composer phpstan
composer cs-fixer-check
```

## License

The SchedulerUiBundle is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
