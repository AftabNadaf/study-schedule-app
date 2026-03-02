import './ActivityItem.css'

export default function ActivityItem({ activity, index }) {
  const isContinued = activity.splitPart === 'continued'
  const isStart     = activity.splitPart === 'start'

  return (
    <div
      className={[
        'activity-item',
        activity.isSplit    ? 'activity-item--split'    : '',
        activity.isComplete ? 'activity-item--complete' : '',
      ].join(' ').trim()}
      data-testid="activity-item"
    >
      <span className="activity-item__index">{index + 1}</span>

      <div className="activity-item__body">
        <span className="activity-item__title">
          {activity.name}
          {isContinued && (
            <span className="activity-item__badge activity-item__badge--continued">
              ↪ Continued
            </span>
          )}
          {isStart && (
            <span className="activity-item__badge activity-item__badge--split">
              → Splits
            </span>
          )}
          {activity.isComplete && (
            <span className="activity-item__badge activity-item__badge--done">
              ✓ Done
            </span>
          )}
        </span>
      </div>

      <span className="activity-item__duration">
        {activity.formattedDuration}
      </span>
    </div>
  )
}
