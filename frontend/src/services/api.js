const BASE_URL = '/api'

export async function fetchSchedule() {
  const response = await fetch(`${BASE_URL}/schedule`)

  if (!response.ok) {
    throw new Error(`Failed to fetch schedule: ${response.status} ${response.statusText}`)
  }

  const json = await response.json()
  return json
}

export async function fetchActivities() {
  const response = await fetch(`${BASE_URL}/activities`)

  if (!response.ok) {
    throw new Error(`Failed to fetch activities: ${response.status} ${response.statusText}`)
  }

  const json = await response.json()
  return json
}
