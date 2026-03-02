import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest'
import { render, screen, waitFor } from '@testing-library/react'
import App from './App'
import * as api from './services/api'

const MOCK_ACTIVITY = {
  activityId: 6421,
  name: 'Getting Started',
  durationMinutes: 3,
  formattedDuration: '3m',
  isComplete: false,
  isSplit: false,
  splitPart: null,
}

const MOCK_SCHEDULE = [
  {
    date: '02-Mar-2026',
    dayOfWeek: 'Monday',
    totalMinutes: 120,
    formattedTime: '2h',
    isHoliday: false,
    holidayName: null,
    activities: [MOCK_ACTIVITY],
  },
]

const MOCK_WEEKLY = [
  {
    week: 10,
    year: 2026,
    startDate: '02-Mar-2026',
    endDate: '06-Mar-2026',
    totalMinutes: 600,
    formattedTime: '10h',
    days: 5,
  },
]

const MOCK_HOLIDAYS = {
  '2026-03-10': 'Commonwealth Day (observed)',
}

describe('App', () => {
  beforeEach(() => {
    vi.spyOn(api, 'fetchSchedule')
  })

  afterEach(() => {
    vi.restoreAllMocks()
  })

  it('shows a loading spinner on initial render', () => {
    api.fetchSchedule.mockReturnValue(new Promise(() => {}))
    render(<App />)
    expect(screen.getByTestId('loading-state')).toBeInTheDocument()
  })

  it('renders the timeline after successful load', async () => {
    api.fetchSchedule.mockResolvedValue({
      success: true,
      data: MOCK_SCHEDULE,
      weekly: MOCK_WEEKLY,
      holidays: MOCK_HOLIDAYS,
      meta: { dailyLimitMinutes: 120, thresholdMinutes: 10, totalDays: 1, totalWeeks: 1 },
    })

    render(<App />)
    await waitFor(() => expect(screen.getByTestId('timeline')).toBeInTheDocument())
    expect(screen.getByText('02-Mar-2026')).toBeInTheDocument()
    expect(screen.getByText('Getting Started')).toBeInTheDocument()
  })

  it('renders the error state when the API call fails', async () => {
    api.fetchSchedule.mockRejectedValue(new Error('Network error'))

    render(<App />)
    await waitFor(() => expect(screen.getByTestId('error-state')).toBeInTheDocument())
    expect(screen.getByText('Network error')).toBeInTheDocument()
  })

  it('shows meta rules in the header after load', async () => {
    api.fetchSchedule.mockResolvedValue({
      success: true,
      data: MOCK_SCHEDULE,
      weekly: [],
      holidays: {},
      meta: { dailyLimitMinutes: 120, thresholdMinutes: 10, totalDays: 1, totalWeeks: 0 },
    })

    render(<App />)
    await waitFor(() => expect(screen.getByText(/Max 120 min\/day/)).toBeInTheDocument())
    expect(screen.getByText(/10 min threshold/)).toBeInTheDocument()
    expect(screen.getByText(/Mon – Fri only/)).toBeInTheDocument()
  })

  it('shows holiday count in header when holidays exist', async () => {
    api.fetchSchedule.mockResolvedValue({
      success: true,
      data: MOCK_SCHEDULE,
      weekly: [],
      holidays: MOCK_HOLIDAYS,
      meta: { dailyLimitMinutes: 120, thresholdMinutes: 10, totalDays: 1, totalWeeks: 0 },
    })

    render(<App />)
    await waitFor(() => expect(screen.getByText(/1 holidays blocked/)).toBeInTheDocument())
  })
})
