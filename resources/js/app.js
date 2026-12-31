import './bootstrap';
import './shell';
import './scan';
import { shrink } from './photo/shrink';

import Alpine from 'alpinejs';

window.Alpine = Alpine;
window.shrinkPhoto = shrink;

Alpine.start();
