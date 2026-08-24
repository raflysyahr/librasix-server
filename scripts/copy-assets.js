import { copyFileSync, mkdirSync, existsSync } from 'fs';
import { dirname } from 'path';
import { fileURLToPath } from 'url';

const __dirname = dirname(fileURLToPath(import.meta.url));
const rootDir = __dirname + '/..';
const publicDir = rootDir + '/public/build/assets';
const nodeModulesChart = rootDir + '/node_modules/chart.js/dist/chart.umd.js';

if (!existsSync(publicDir)) {
    mkdirSync(publicDir, { recursive: true });
}

if (existsSync(nodeModulesChart)) {
    copyFileSync(nodeModulesChart, publicDir + '/chart.umd.min.js');
    console.log('Chart.js copied to public/build/assets/chart.umd.min.js');
}

const fontDir = publicDir + '/fonts';
if (!existsSync(fontDir)) {
    mkdirSync(fontDir, { recursive: true });
}
