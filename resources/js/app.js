import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import { createDatasetShowApp } from './modules/iklan/dataset-show';

window.Alpine = Alpine;
window.Chart = Chart;

// Modul Iklan Alpine components
window.iklanDatasetShowApp = createDatasetShowApp;

Alpine.data('iklanDatasetShowApp', createDatasetShowApp);

Alpine.start();
