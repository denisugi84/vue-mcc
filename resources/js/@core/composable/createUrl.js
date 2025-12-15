import { stringifyQuery } from 'ufo'
import { computed, toValue } from 'vue'

export const createUrl = (url, options) => computed(() => {
  if (!options?.query)
    return toValue(url)

  const _url = toValue(url)
  const _query = toValue(options?.query)

  // Convert reactive values to plain values and drop null/undefined/empty-string entries
  const entries = Object.entries(_query || {})
    .map(([key, val]) => {
      // Unwrap refs and reactive objects to plain values
      const unwrapped = toValue(val)

      // For refs/computed, get the actual value without the reactive wrapper
      return [key, unwrapped]
    })
    .filter(([, val]) => val !== null && val !== undefined && !(typeof val === 'string' && val === ''))

  if (entries.length === 0)
    return _url

  const queryObj = Object.fromEntries(entries)

  return `${_url}?${stringifyQuery(queryObj)}`
})
