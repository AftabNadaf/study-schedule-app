import { describe, it, expect } from 'vitest'
import { render, screen, fireEvent } from '@testing-library/react'
import Timeline from './Timeline'

// ── Fixtures ────────────────────────────────────────────────────────────────

const makeActivity = (activityId, name, durationMinutes, isSplit = false, splitPart = undefined) => ({
  activityId,
  name,
  durationMinutes,
  formattedDuration: durationMinutes >= 60
    ? `${Math.floor(durationMinutes / 60)}h ${durationMinutes % 60 > 0 ? (durationMinutes % 60) + 'm' : ''}`.trim()
    : `${durationMinutes}m`,
  isComplete: false,
  isSplit,
  splitPart: splitPart ?? null,
})

const makeDay = (date, dayOfWeek, totalMinutes, formattedTime, activities, isHoliday = false, holidayName = null) => ({
  date,
  dayOfWeek,
  totalMinutes,
  formattedTime,
  isHoliday,
  holidayName,
  activities,
})

const SAMPLE_SCHEDULE = [
  makeDay('02-Mar-2026', 'Monday', 118, '1h 58m', [
    makeActivity(6421, 'Getting Started',         3),
    makeActivity(6422, 'Intro to Your Course',    3),
    makeActivity(6423, 'Module 1: Reading Assignment', 7),
    makeActivity(6424, 'Module 1: Interactive Exercise', 5),
    makeActivity(6425, 'Module 1: Quiz',          31),
    makeActivity(6426, 'Module 1: Exam',          60, true, 'start'),
  ]),
  makeDay('03-Mar-2026', 'Tuesday', 122, '2h 2m', [
    makeActivity(6426, 'Module 1: Exam',          51, true, 'continued'),
    makeActivity(6427, 'Module 2: Reading Assignment', 6),
    makeActivity(6428, 'Module 2: Interactive Exercise', 8),
    makeActivity(6429, 'Module 2: Quiz',          30),
    makeActivity(6430, 'Module 2: Exam',          27, true, 'start'),
  ]),
]

const WEEKLY_SUMMARY = [
  { week: 10, year: 2026, startDate: '02-Mar-2026', endDate: '06-Mar-2026', totalMinutes: 600, formattedTime: '10h', days: 5 },
  { week: 11, year: 2026, startDate: '09-Mar-2026', endDate: '13-Mar-2026', totalMinutes: 580, formattedTime: '9h 40m', days: 5 },
]

// ── Tests ────────────────────────────────────────────────────────────────────

describe('Timeline', () => {
  it('renders empty state when schedule is empty', () => {
    render(<Timeline schedule={[]} />)
    expect(screen.getByTestId('timeline-empty')).toBeInTheDocument()
  })

  it('renders empty state when schedule is undefined', () => {
    render(<Timeline />)
    expect(screen.getByTestId('timeline-empty')).toBeInTheDocument()
  })

  it('renders timeline container when schedule has data', () => {
    render(<Timeline schedule={SAMPLE_SCHEDULE} />)
    expect(screen.getByTestId('timeline')).toBeInTheDocument()
  })

  it('shows correct number of study days in summary', () => {
    render(<Timeline schedule={SAMPLE_SCHEDULE} />)
    const label = screen.getByText('Study Days')
    const value = label.closest('.timeline__summary-stat').querySelector('.timeline__summary-value')
    expect(value).toHaveTextContent('2')
  })

  it('displays all day dates', () => {
    render(<Timeline schedule={SAMPLE_SCHEDULE} />)
    expect(screen.getByText('02-Mar-2026')).toBeInTheDocument()
    expect(screen.getByText('03-Mar-2026')).toBeInTheDocument()
  })

  it('displays formatted study time for each day', () => {
    render(<Timeline schedule={SAMPLE_SCHEDULE} />)
    expect(screen.getByText('1h 58m')).toBeInTheDocument()
    expect(screen.getByText('2h 2m')).toBeInTheDocument()
  })

  it('renders activity names', () => {
    render(<Timeline schedule={SAMPLE_SCHEDULE} />)
    expect(screen.getByText('Getting Started')).toBeInTheDocument()
    expect(screen.getByText('Intro to Your Course')).toBeInTheDocument()
    expect(screen.getByText('Module 2: Reading Assignment')).toBeInTheDocument()
  })

  it('shows "Continued" badge for a continued split activity', () => {
    render(<Timeline schedule={SAMPLE_SCHEDULE} />)
    expect(screen.getByText('↪ Continued')).toBeInTheDocument()
  })

  it('shows "Splits" badge for the start of a split activity', () => {
    render(<Timeline schedule={SAMPLE_SCHEDULE} />)
    // Both days have a split-start activity so there are multiple badges
    expect(screen.getAllByText('→ Splits').length).toBeGreaterThanOrEqual(1)
  })

  it('shows the day-of-week label', () => {
    render(<Timeline schedule={SAMPLE_SCHEDULE} />)
    expect(screen.getByText('Monday')).toBeInTheDocument()
    expect(screen.getByText('Tuesday')).toBeInTheDocument()
  })

  it('shows total activity slots in summary', () => {
    render(<Timeline schedule={SAMPLE_SCHEDULE} />)
    const label = screen.getByText('Activity Slots')
    const value = label.closest('.timeline__summary-stat').querySelector('.timeline__summary-value')
    // 6 + 5 = 11 activities
    expect(value).toHaveTextContent('11')
  })

  // ── Holiday ──────────────────────────────────────────────────────────────

  it('renders a holiday day with the holiday name', () => {
    const schedule = [
      makeDay('10-Mar-2026', 'Tuesday', 0, '0m', [], true, 'Commonwealth Day (observed)')
    ]
    render(<Timeline schedule={schedule} />)
    expect(screen.getByText(/Commonwealth Day/)).toBeInTheDocument()
    expect(screen.getByText(/No Study/)).toBeInTheDocument()
  })

  // ── Weekly table ─────────────────────────────────────────────────────────

  it('shows weekly breakdown button when weekly data is provided', () => {
    render(<Timeline schedule={SAMPLE_SCHEDULE} weekly={WEEKLY_SUMMARY} />)
    expect(screen.getByText(/Weekly Study Time Breakdown/)).toBeInTheDocument()
  })

  it('toggles weekly table visibility on button click', () => {
    render(<Timeline schedule={SAMPLE_SCHEDULE} weekly={WEEKLY_SUMMARY} />)

    expect(screen.queryByTestId('weekly-table')).not.toBeInTheDocument()

    fireEvent.click(screen.getByText(/Weekly Study Time Breakdown/))
    expect(screen.getByTestId('weekly-table')).toBeInTheDocument()

    fireEvent.click(screen.getByText(/Weekly Study Time Breakdown/))
    expect(screen.queryByTestId('weekly-table')).not.toBeInTheDocument()
  })

  it('shows correct week numbers in the weekly table', () => {
    render(<Timeline schedule={SAMPLE_SCHEDULE} weekly={WEEKLY_SUMMARY} />)
    fireEvent.click(screen.getByText(/Weekly Study Time Breakdown/))

    expect(screen.getByText('W10')).toBeInTheDocument()
    expect(screen.getByText('W11')).toBeInTheDocument()
  })

  it('shows weekly formatted times in the table', () => {
    render(<Timeline schedule={SAMPLE_SCHEDULE} weekly={WEEKLY_SUMMARY} />)
    fireEvent.click(screen.getByText(/Weekly Study Time Breakdown/))

    expect(screen.getByText('10h')).toBeInTheDocument()
    expect(screen.getByText('9h 40m')).toBeInTheDocument()
  })
})
