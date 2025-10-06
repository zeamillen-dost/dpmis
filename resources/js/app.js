import '../css/app.css';
import './bootstrap';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { createPinia } from 'pinia';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { usePage } from '@inertiajs/vue3';

import GuestLayout from '@/Layouts/GuestLayout.vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

import { library } from '@fortawesome/fontawesome-svg-core'
import { fas } from '@fortawesome/free-solid-svg-icons'
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome'
import axios from 'axios'


library.add(fas)

createInertiaApp({
  title: (title) =>  {
    const appName = import.meta.env.VITE_APP_NAME || 'DPMIS';
    return title ? `${title} - ${appName}` : appName
  },
  resolve: async name => {
    const pages = import.meta.glob('./Pages/**/*.vue');

    const page = (await pages[`./Pages/${name}.vue`]()).default;

    page.layout ??= () => {
      const auth = usePage().props;
      // const auth = $page.props.auth
      const layout = auth?.auth?.user ? AuthenticatedLayout : GuestLayout;
      return h(layout, null, {
        default: () => h(page, auth),
      });
    };

    return page;
  },
  setup({ el, App, props, plugin }) {
    const vueApp = createApp({ render: () => h(App, props) })
    
    const pinia = createPinia()

    vueApp
      .component('font-awesome-icon', FontAwesomeIcon)
      .use(plugin)
      .use(pinia)
      .use(ZiggyVue)
      .mount(el)

       //  Auto logout after 4 hours of inactivity
    const logoutAfter = 4 * 60 * 60 * 1000; // 4 hours
    let inactivityTimeout;

    const resetInactivityTimer = () => {
      clearTimeout(inactivityTimeout)
      inactivityTimeout = setTimeout(async () => {
        alert('You have been logged out due to 4 hours of inactivity.')
        await axios.post('/logout')
        window.location.href = '/' // redirect to login or homepage
      }, logoutAfter)
    }

    ['click', 'mousemove', 'keydown', 'scroll', 'touchstart'].forEach(event => {
      window.addEventListener(event, resetInactivityTimer)
    })

    resetInactivityTimer()
  },
  progress: {
      color: '#4B5563',
  },
})
