import './vue.css';

import { createApp } from 'vue/dist/vue.esm-bundler';
import App from './components/root';
import Score from './components/score';
import Timer from './components/timer';

let app = createApp(App);

app.component('score', Score);
app.component('timer', Timer);

app.mount('#vue-app');