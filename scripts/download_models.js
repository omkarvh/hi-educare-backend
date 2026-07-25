/**
 * Download face-api.js models to the local face-models directory.
 * Run this once after `npm install`:
 *   node download_models.js
 */

const https = require('https');
const fs = require('fs');
const path = require('path');

const MODEL_DIR = path.join(__dirname, 'face-models');
const BASE_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api/model';

const models = [
    'ssd_mobilenetv1_model-weights_manifest.json',
    'ssd_mobilenetv1_model-shard1',
    'ssd_mobilenetv1_model-shard2',
    'face_landmark_68_model-weights_manifest.json',
    'face_landmark_68_model-shard1',
    'face_recognition_model-weights_manifest.json',
    'face_recognition_model-shard1',
    'face_recognition_model-shard2',
];

function downloadFile(url, dest) {
    return new Promise((resolve, reject) => {
        const file = fs.createWriteStream(dest);
        https.get(url, (response) => {
            if (response.statusCode === 301 || response.statusCode === 302) {
                https.get(response.headers.location, (redirected) => {
                    redirected.pipe(file);
                    file.on('finish', () => { file.close(); resolve(); });
                }).on('error', reject);
            } else {
                response.pipe(file);
                file.on('finish', () => { file.close(); resolve(); });
            }
        }).on('error', reject);
    });
}

async function main() {
    if (!fs.existsSync(MODEL_DIR)) {
        fs.mkdirSync(MODEL_DIR, { recursive: true });
    }

    console.log('Downloading face-api.js models...');
    
    for (const model of models) {
        const url = `${BASE_URL}/${model}`;
        const dest = path.join(MODEL_DIR, model);
        
        if (fs.existsSync(dest)) {
            console.log(`  ✓ Already exists: ${model}`);
            continue;
        }
        
        process.stdout.write(`  ↓ Downloading: ${model}...`);
        try {
            await downloadFile(url, dest);
            console.log(' ✓');
        } catch (err) {
            console.log(` ✗ ${err.message}`);
        }
    }

    console.log('\nDone! Models saved to:', MODEL_DIR);
}

main();
