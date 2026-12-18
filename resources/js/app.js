import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import { createDatasetShowApp } from './modules/iklan/dataset-show';
import { createEvaluationRow } from './modules/penandaan/evaluation-row';
import { createPenandaanDashboard } from './modules/penandaan/dashboard';

window.Alpine = Alpine;
window.Chart = Chart;

// Modul Iklan Alpine components
window.iklanDatasetShowApp = createDatasetShowApp;

Alpine.data('iklanDatasetShowApp', createDatasetShowApp);

Alpine.data('penandaanEvaluationRow', createEvaluationRow);

Alpine.data('penandaanDashboard', createPenandaanDashboard);

Alpine.start();
