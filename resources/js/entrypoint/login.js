
import './bootstrap'

import { createApp } from 'vue'
import Login from './../components/special/auth/Login.vue'

import { registerSW } from 'virtual:pwa-register'

registerSW({
    immediate: true,
})

createApp(Login).mount('#app')
