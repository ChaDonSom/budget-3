# Architecture

Somero Budget uses a Vue 3 single-page app and a Laravel API.

- `npm start` launches Laravel server and queue processes with PHP 8.2, plus the Vite dev server.
- `src/main.ts` starts the Vue app; `src/router/` maps routes to Vue pages with hash history. On Laravel Cloud the build copies `dist/` into `public/` and `routes/web.php` serves `index.html` at `/`.
- `src/home/` renders the budget table and owns its display settings and calculations.
- `src/forecast/` (`Forecast.vue` page, `ForecastCalendar.vue` grid + mobile popup, `ForecastWeekDetails.vue` pay/obligations/extra breakdown) builds an extendable forecast from unfinished account updates, groups amounts by Thursday pay week, keeps full displayed paycheck weeks in calendar totals, and adds optional account-scoped weekly income saved in browser storage.
- `src/store/` holds client state and fetches authenticated API data with Axios.
- `app/Http/Controllers/` serves API resources; `routes/api.php` applies Sanctum authentication.
- `app/Models/` owns account and scheduled-update data. `AccountBatchUpdate` stores date, amount links, repeat interval, and next-recurrence link.
- `app/Jobs/` runs scheduled updates. Handling a repeated update creates or refreshes its next recurrence.
- `database/migrations/` defines persistent schema; `database/seeders/` supplies data. The forecast demo seeder runs only in local environments.
- `tests/` contains Laravel test suites.

The frontend reads account updates from the accounts API. The API loads unfinished updates with their account pivot amounts. The batch-update model advances repeated updates when scheduled jobs handle them.

## Concept index

- Forecast > scheduled occurrences and paycheck-week totals > payments, extra funds > `src/forecast/index.ts:forecastOccurrences`, `src/forecast/Forecast.vue:calendarWeeksByStart`
- Forecast > calendar pay-week boundary > displayed month start > `src/forecast/index.ts:forecastCalendarStart`
- Forecast > calendar totals keep completed updates (fetched from `/api/batch-updates`) so a pay week's number doesn't shrink as payments are processed > `src/forecast/index.ts:completedOccurrences`, `src/forecast/Forecast.vue:loadCompletedUpdates`
