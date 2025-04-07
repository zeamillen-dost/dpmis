import '../css/app.css';
import './bootstrap';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { usePage } from '@inertiajs/vue3';

import GuestLayout from '@/Layouts/GuestLayout.vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

import { library } from '@fortawesome/fontawesome-svg-core'
import { fas } from '@fortawesome/free-solid-svg-icons'
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome'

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
        console.log("pageProps:", usePage); // should NOT be undefined now
        const layout = auth?.auth?.user ? AuthenticatedLayout : GuestLayout;
        return h(layout, null, {
          default: () => h(page, auth),
        });
      };
  
      return page;
    },
    setup({ el, App, props, plugin }) {
      const vueApp = createApp({ render: () => h(App, props) })
  
      vueApp
        .component('font-awesome-icon', FontAwesomeIcon)
        .use(plugin)
        .use(ZiggyVue)
        .mount(el)
    },
    progress: {
        color: '#4B5563',
    },
  })
