import ActivityItem from './ActivityItem'
import './DayCard.css'

const DAY_COLORS = ['#6366f1', '#0ea5e9', '#10b981', '#f59e0b', '#8b5cf6']

export default function DayCard({ day, dayIndex }) {
  const accentColor = day.isHoliday ? '#94a3b8' : DAY_COLORS[dayIndex % DAY_COLORS.length]

  return (
    <div className={`day-card ${day.isHoliday ? 'day-card--holiday' : ''}`} style={{ '--accent': accentColor }}>
      <div className="day-card__connector">
        <div className="day-card__dot" />
        <div className="day-card__line" />
      </div>

      <div className="day-card__content">
        <div className="day-card__header">
          <div className="day-card__date-block">
            <span className="day-card__day-name">{day.dayOfWeek}</span>
            <span className="day-card__date">{day.date}</span>
          </div>

          {day.isHoliday ? (
            <div className="day-card__holiday-badge">
              🏖 {day.holidayName} — No Study
            </div>
          ) : (
            <div className="day-card__time-badge">
              <ClockIcon />
              Study Time: <strong>{day.formattedTime}</strong>
            </div>
          )}
        </div>

        {!day.isHoliday && day.activities.length > 0 && (
          <div className="day-card__activities">
            {day.activities.map((activity, idx) => (
              <ActivityItem
                key={`${activity.activityId}-${idx}`}
                activity={activity}
                index={idx}
              />
            ))}
          </div>
        )}
      </div>
    </div>
  )
}

function ClockIcon() {
  return (
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" aria-hidden="true">
      <circle cx="12" cy="12" r="10" />
      <polyline points="12 6 12 12 16 14" />
    </svg>
  )
}
