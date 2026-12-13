import { defineConfig } from '@quasar/app-vite'

export default defineConfig(() => {
  return {
    boot: ['i18n'],

    css: ['app.scss'],

    extras: [],

    build: {
      vueRouterMode: 'history',

      typescript: {
        strict: true,
        vueShim: true,
      },

      vitePlugins: [
        [
          '@intlify/unplugin-vue-i18n/vite',
          {
            include: ['./src/i18n/**/*.json'],
          },
        ],
      ],
    },

    devServer: {
      open: false,
      host: '0.0.0.0',
      port: 9000,
      allowedHosts: true,
    },

    framework: {
      config: {},
      plugins: [],
    },

    animations: [],

    pwa: {
      workboxMode: 'GenerateSW',
      injectPwaMetaTags: true,
      swFilename: 'sw.js',
      manifestFilename: 'manifest.json',
      useCredentials: false,
      extendPWAGenerateSWOptions(cfg) {
        // Prevent the SW from intercepting navigations to Laravel/Filament paths.
        cfg.navigateFallbackDenylist.push(/^\/(admin|livewire|filament|api)(\/|$)/)
      },
    },
  }
})
