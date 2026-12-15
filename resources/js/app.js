import 'bootstrap/dist/js/bootstrap.bundle.min.js';
import './shared/http.js';
import { installSessionPageGuard } from './shared/session-page-guard.js';

installSessionPageGuard(window, document);
