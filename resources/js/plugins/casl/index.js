import { createMongoAbility } from '@casl/ability'
import { abilitiesPlugin } from '@casl/vue'

export default function (app) {
  const userAbilityRules = useCookie('userAbilityRules')

  // Parse cookie value if it's a string (some runtimes serialize cookies)
  let parsedRules = userAbilityRules.value ?? []
  if (typeof parsedRules === 'string') {
    try {
      parsedRules = JSON.parse(parsedRules)
    } catch (e) {
      console.warn('[CASL] Failed to parse userAbilityRules cookie:', parsedRules)
      parsedRules = []
    }
  }

  console.debug('[CASL] Initial ability rules:', parsedRules)

  const initialAbility = createMongoAbility(parsedRules ?? [])

  app.use(abilitiesPlugin, initialAbility, {
    useGlobalProperties: true,
  })
}
