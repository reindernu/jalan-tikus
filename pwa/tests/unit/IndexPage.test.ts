import { mount } from '@vue/test-utils'
import { createI18n } from 'vue-i18n'
import IndexPage from '@/pages/IndexPage.vue'
import en from '@/i18n/en.json'

const i18n = createI18n({
  locale: 'en',
  legacy: false,
  messages: { en },
})

describe('IndexPage', () => {
  it('renders the app name', () => {
    const wrapper = mount(IndexPage, {
      global: {
        plugins: [i18n],
      },
    })
    expect(wrapper.text()).toContain('Jalan Tikus')
  })
})
