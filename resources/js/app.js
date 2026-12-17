import 'bootstrap/dist/js/bootstrap.bundle.min.js';
import { installSessionPageGuard } from './shared/session-page-guard.js';
import { installContextTransitions } from './warga/context.js';
import { installEws } from './warga/ews.js';
import { installScreening } from './warga/screening.js';

installSessionPageGuard(window, document);
installContextTransitions(window, document);
document.querySelectorAll('[data-ews-screen]').forEach(root => installEws(root));
document.querySelectorAll('[data-screening-step]').forEach(root => installScreening(root));
