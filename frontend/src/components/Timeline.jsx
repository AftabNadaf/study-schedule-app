import { useState } from 'react'
import DayCard from './DayCard'
import './Timeline.css'

export default function Timeline({ schedule, weekly = [] }) {
  const [showWeekly, setShowWeekly] = useState(false)

  if (!schedule || schedule.length === 0) {
    return (
      <div className="timeline timeline--empty" data-testid="timeline-empty">
        <p>No schedule data available.</p>
      </div>
    )
  }

  const totalMinutes    = schedule.reduce((s, d) => s + d.totalMinutes, 0)
  const totalHours      = Math.floor(totalMinutes / 60)
  const totalMins       = totalMinutes % 60
  const totalActivities = schedule.reduce((s, d) => s + d.activities.length, 0)

  return (
    <div className="timeline" data-testid="timeline">
      <div className="timeline__summary">
        <SummaryStat value={schedule.length} label="Study Days" />
        <div className="timeline__summary-divider" />
        <SummaryStat
          value={`${totalHours > 0 ? totalHours + 'h ' : ''}${totalMins > 0 ? totalMins + 'm' : ''}`}
          label="Total Study Time"
        />
        <div className="timeline__summary-divider" />
        <SummaryStat value={totalActivities} label="Activity Slots" />
        {weekly.length > 0 && (
          <>
            <div className="timeline__summary-divider" />
            <SummaryStat value={weekly.length} label="Weeks" />
          </>
        )}
      </div>

      {weekly.length > 0 && (
        <div className="timeline__weekly-section">
          <button
            className="timeline__weekly-toggle"
            onClick={() => setShowWeekly(v => !v)}
            aria-expanded={showWeekly}
          >
            <span>📊 Weekly Study Time Breakdown</span>
            <span className="timeline__weekly-chevron">{showWeekly ? '▲' : '▼'}</span>
          </button>

          {showWeekly && (
            <div className="timeline__weekly-table-wrap" data-testid="weekly-table">
              <table className="timeline__weekly-table">
                <thead>
                  <tr>
                    <th>Week</th>
                    <th>From</th>
                    <th>To</th>
                    <th>Days</th>
                    <th>Total Time</th>
                  </tr>
                </thead>
                <tbody>
                  {weekly.map((w, i) => (
                    <tr key={i}>
                      <td><span className="week-pill">W{w.week}</span></td>
                      <td>{w.startDate}</td>
                      <td>{w.endDate}</td>
                      <td>{w.days}</td>
                      <td><strong>{w.formattedTime}</strong></td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>
      )}

      <div className="timeline__legend">
        <LegendItem color="#6366f1" label="Normal activity" />
        <LegendItem color="#f59e0b" label="Split / continued" />
        <LegendItem color="#94a3b8" label="Holiday — no study" dashed />
      </div>

      <div className="timeline__days">
        {schedule.map((day, index) => (
          <DayCard key={day.date} day={day} dayIndex={index} />
        ))}
      </div>
    </div>
  )
}

function SummaryStat({ value, label }) {
  return (
    <div className="timeline__summary-stat">
      <span className="timeline__summary-value">{value}</span>
      <span className="timeline__summary-label">{label}</span>
    </div>
  )
}

function LegendItem({ color, label, dashed = false }) {
  return (
    <span className="timeline__legend-item">
      <span
        className="timeline__legend-dot"
        style={{
          background: color,
          border: dashed ? `2px dashed ${color}` : 'none',
          opacity: dashed ? 0.6 : 1,
        }}
      />
      {label}
    </span>
  )
}
