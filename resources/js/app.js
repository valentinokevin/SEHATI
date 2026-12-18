import 'bootstrap/dist/js/bootstrap.bundle.min.js';
import { installSessionPageGuard } from './shared/session-page-guard.js';
import { installContextTransitions } from './warga/context.js';
import { installEws } from './warga/ews.js';
import { installScreening } from './warga/screening.js';
import { installAvailability } from './warga/availability.js';

import { installAssistance, installAssistanceInbox } from './warga/assistance.js';

document.querySelectorAll('[data-assistance]').forEach(root => installAssistance(root));
document.querySelectorAll('[data-assistance-inbox]').forEach(root => installAssistanceInbox(root));
installSessionPageGuard(window, document);
installContextTransitions(window, document);
document.querySelectorAll('[data-ews-screen]').forEach(root => installEws(root));
document.querySelectorAll('[data-screening-step]').forEach(root => installScreening(root));

document.querySelectorAll('[data-availability]').forEach(root => installAvailability(root));

import { installConsultation, installConsultationHandover } from './warga/consultation.js';
document.querySelectorAll('[data-consultation]').forEach(root => installConsultation(root));
document.querySelectorAll('[data-consultation-handover]').forEach(form => installConsultationHandover(form));

import { installDoctorWorkflow } from './warga/doctor-workflow.js';
document.querySelectorAll('[data-doctor-workflow]').forEach(root => installDoctorWorkflow(root));

import { installQueueCleanup, installSyncStatus } from './warga/sync-queue.js';
installQueueCleanup(window, document);
document.querySelectorAll('[data-sync-status]').forEach(root => installSyncStatus(root));

import { installKioskOperations } from './kader/kiosk-operations.js';
document.querySelectorAll('[data-kiosk-operations]').forEach(root => installKioskOperations(root));
