import './bootstrap';
import './portal-ui';
import Alpine from 'alpinejs';
import notificationBell from './notification-bell';

Alpine.data('notificationBell', notificationBell);

window.Alpine = Alpine;

Alpine.start();
