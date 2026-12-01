import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import { createDatasetShowApp } from './modules/iklan/dataset-show';

window.Alpine = Alpine;
window.Chart = Chart;

// Modul Iklan Alpine components
window.iklanDatasetShowApp = createDatasetShowApp;
window.datasetShowApp = createDatasetShowApp;

Alpine.data('iklanDatasetShowApp', createDatasetShowApp);
Alpine.data('datasetShowApp', createDatasetShowApp);

Alpine.start();
