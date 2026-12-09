import { defineBoot } from '@quasar/app-vite'
import { createI18n } from 'vue-i18n'
import { messages } from '@/i18n'

const i18n = createI18n({
  locale: 'en',
  legacy: false,
  messages,
})

export default defineBoot(({ app }) => {
  app.use(i18n)
})

export { i18n }
