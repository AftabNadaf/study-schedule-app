import { useEffect, useState } from 'react'
import Timeline from './components/Timeline'
import { fetchSchedule } from './services/api'
import './App.css'

export default function App() {
  const [schedule, setSchedule] = useState([])
  const [weekly,   setWeekly]   = useState([])
  const [holidays, setHolidays] = useState({})
  const [meta,     setMeta]     = useState(null)
  const [loading,  setLoading]  = useState(true)
  const [error,    setError]    = useState(null)

  useEffect(() => {
    fetchSchedule()
      .then((json) => {
        setSchedule(json.data     ?? [])
        setWeekly(json.weekly     ?? [])
        setHolidays(json.holidays ?? {})
        setMeta(json.meta         ?? null)
      })
      .catch((err) => setError(err.message))
      .finally(() => setLoading(false))
  }, [])

  const holidayCount = Object.keys(holidays).length

  return (
    <div className="app">
      <header className="app-header">
        <div className="app-header__inner">
          <div className="app-header__icon" aria-hidden="true">📚</div>
          <div>
            <h1 className="app-header__title">Weekly Study Schedule</h1>
            <p className="app-header__subtitle">
              Recommended plan for your upcoming exam — activities start today
            </p>
          </div>
        </div>

        {meta && (
          <div className="app-header__rules">
            <span>⏱ Max {meta.dailyLimitMinutes} min/day</span>
            <span className="app-header__sep">·</span>
            <span>📐 {meta.thresholdMinutes} min threshold</span>
            <span className="app-header__sep">·</span>
            <span>📅 Mon – Fri only</span>
            {holidayCount > 0 && (
              <>
                <span className="app-header__sep">·</span>
                <span>🏖 {holidayCount} holidays blocked</span>
              </>
            )}
          </div>
        )}
      </header>

      <main className="app-main">
        {loading && (
          <div className="app-state" data-testid="loading-state">
            <div className="app-spinner" />
            <p>Loading your study schedule…</p>
          </div>
        )}

        {error && (
          <div className="app-state app-state--error" data-testid="error-state">
            <div className="app-state__icon">⚠️</div>
            <p className="app-state__title">Could not load schedule</p>
            <p className="app-state__detail">{error}</p>
            <p className="app-state__hint">
              Make sure the Laravel API is running on port 8000 (<code>php artisan serve --port=8000</code>).
            </p>
          </div>
        )}

        {!loading && !error && (
          <Timeline schedule={schedule} weekly={weekly} />
        )}
      </main>
    </div>
  )
}
