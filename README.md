# Kaplan Study Schedule

A PHP (Laravel 12) + React 19 application that displays a recommended weekly study schedule for a student preparing for an upcoming exam.

## Project Structure

```
Kaplan Project/
├── backend/    Laravel 12 API  (PHP 8.3)
└── frontend/   React 19 + Vite
```

---

## Scheduling Rules

| Rule | Value |
|------|-------|
| Daily study limit | **120 minutes** (Mon–Fri only) |
| Threshold | **10 min** — if `remaining + 10 ≥ next activity`, fit it in the same day |
| Split | If an activity exceeds the threshold it is split: remaining minutes today, the rest carry forward to the next day |
| Weekends | Skipped — no activities on Saturday/Sunday |
| Holidays | Static list; any holiday date is skipped and activities carry forward |
| Start date | Current date (weekends/holidays auto-advance to next available day) |

---

## Backend (Laravel 12 / PHP 8.3)

### Model Classes

| Class | Purpose |
|-------|---------|
| `App\Models\Activity` | Value object for a raw activity (`activityId`, `name`, `durationMinutes`, `isComplete`) |
| `App\Models\ScheduledActivity` | Activity placed in a day slot; carries split metadata (`isSplit`, `splitPart`) |
| `App\Models\DaySchedule` | One day in the schedule; accumulates `ScheduledActivity` items and computes totals |

### Service

`App\Services\StudyScheduleService`

| Method | Description |
|--------|-------------|
| `getActivities()` | Loads `Activity[]` from `storage/app/activities.json` |
| `getHolidays()` | Returns static `['Y-m-d' => 'Name']` holiday map |
| `buildSchedule(?Carbon)` | Produces `DaySchedule[]` with threshold/split logic |
| `calculateWeeklyStudyTime(array)` | Groups schedule by ISO week; returns weekly summary |
| `nextAvailableDate(Carbon, array)` | Advances past weekends and holidays |

### Controller

`App\Http\Controllers\ScheduleController`

| Route | Method | Returns |
|-------|--------|---------|
| `GET /api/schedule` | `index()` | Full schedule + weekly summary + holidays + meta |
| `GET /api/activities` | `activities()` | Raw activity list |

### Running

```bash
cd backend
php artisan serve --port=8000
```

### Unit Tests — 31 tests / 156 assertions

```bash
cd backend
php artisan test --testsuite=Unit
```

**Coverage:**

| Suite | Tests | What is covered |
|-------|-------|-----------------|
| `ActivityTest` | 3 | `fromArray`, `toArray`, default `isComplete` |
| `DayScheduleTest` | 12 | `getTotalMinutes`, `getFormattedStudyTime`, `getFormattedDate`, `getDayOfWeek`, `isHoliday`, `toArray`, static `formatMinutes` |
| `StudyScheduleServiceTest` | 16 | `nextAvailableDate` (weekends, holidays, chained), `getActivities` (real JSON), weekend/holiday skipping, daily-limit enforcement, threshold scenario, split scenario, sequence preservation, weekly summary |

---

## Frontend (React 19 + Vite)

### Component Tree

```
App
└── Timeline        — summary strip, weekly breakdown table, legend
    └── DayCard     — date header, study time badge (or holiday badge)
        └── ActivityItem — title, duration pill, split/continued badges
```

### Running

```bash
cd frontend
npm install
npm run dev
```

Open **http://localhost:5173**

> The Vite dev server proxies `/api/*` → `http://localhost:8000` so the Laravel server must be running.

### Unit Tests — 21 tests

```bash
cd frontend
npm test
```

**Coverage:**

| Suite | Tests |
|-------|-------|
| `App.test.jsx` | Loading state, successful load, error state, meta rules display, holiday count |
| `Timeline.test.jsx` | Empty/undefined schedule, summary stats, dates, study times, activity names, split badges, holiday day, weekly table toggle, week numbers, weekly times |

---

## Holiday Feature (Bonus)

Holidays are declared as a static map in `StudyScheduleService::getHolidays()`:

```php
'2026-03-10' => 'Commonwealth Day (observed)',
'2026-03-20' => 'Spring Equinox (study break)',
'2026-04-03' => 'Good Friday',
// ...
```

When `buildSchedule()` advances the current date it calls `nextAvailableDate()` which skips both weekends AND holiday dates. The React UI renders holiday days with a dashed card and a "🏖 Holiday — No Study" badge.

---

## Scheduling Algorithm

```
DAILY_LIMIT = 120 min   THRESHOLD = 10 min

nextAvailableDate(date):
    while date is weekend OR date is holiday:
        date += 1 day

for each activity:
    if activity.duration ≤ remaining:
        → add to current day

    elif remaining + THRESHOLD ≥ activity.duration:
        → add to current day (threshold overflow allowed)
        → close the day

    else:
        → add remaining minutes to current day  (splitPart = 'start')
        → carry over rest to next available day (splitPart = 'continued')
```
