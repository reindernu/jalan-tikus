import { register } from 'register-service-worker'

register(import.meta.env.QUASAR_SERVICE_WORKER_FILE, {
  ready() {},
  registered() {},
  cached() {},
  updatefound() {},
  updated() {},
  offline() {},
  error() {},
})
