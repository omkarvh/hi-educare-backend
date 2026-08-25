/**
 * NSFW batch classifier for Laravel's `php artisan nsfw:scan` (Node engine).
 *
 * Uses ONLY @tensorflow/tfjs-node (prebuilt binary — no native compile, no
 * `canvas`, no `nsfwjs` package) so there is no tfjs version-matching hazard.
 * It loads the SAME model the browser engine uses (public/models/nsfw) and
 * replicates NSFWJS's preprocessing: resize 224, /255, predict, read the 5
 * softmax classes [Drawing, Hentai, Neutral, Porn, Sexy].
 *
 * Setup (one time, on a host with Node):
 *   cd scripts/ && npm install @tensorflow/tfjs-node
 *
 * Usage:
 *   node nsfw_scan.js /abs/img1.jpg /abs/img2.png ...
 *
 * Output (stdout, one JSON array):
 *   [{"path":"...","unsafe":0.01,"labels":{...}}, {"path":"...","error":"..."}]
 */

const fs = require('fs');
const path = require('path');

const CLASSES = ['Drawing', 'Hentai', 'Neutral', 'Porn', 'Sexy'];

async function main() {
    const paths = process.argv.slice(2);
    if (paths.length === 0) {
        console.log(JSON.stringify([]));
        return;
    }

    let tf;
    try {
        tf = require('@tensorflow/tfjs-node');
    } catch (e) {
        console.log(JSON.stringify({ fatal: 'tfjs-node not installed: ' + e.message }));
        process.exit(2);
    }

    const modelJson = 'file://' + path.join(__dirname, '..', 'public', 'models', 'nsfw', 'model.json');

    let model;
    try {
        model = await tf.loadLayersModel(modelJson);
    } catch (e) {
        console.log(JSON.stringify({ fatal: 'model load failed: ' + e.message }));
        process.exit(3);
    }

    const results = [];

    for (const p of paths) {
        try {
            if (!fs.existsSync(p)) {
                results.push({ path: p, error: 'file not found' });
                continue;
            }

            const buf = fs.readFileSync(p);

            const probs = tf.tidy(() => {
                // decodeImage handles jpg/png/gif/bmp natively.
                const img = tf.node.decodeImage(buf, 3)
                    .resizeBilinear([224, 224])
                    .toFloat()
                    .div(255)
                    .expandDims(0);
                const out = model.predict(img);
                return out.dataSync();
            });

            const labels = {};
            CLASSES.forEach((c, i) => { labels[c] = +(probs[i] || 0).toFixed(4); });
            const unsafe = Math.min(1, (labels.Porn || 0) + (labels.Hentai || 0) + (labels.Sexy || 0) * 0.6);

            results.push({ path: p, unsafe: +unsafe.toFixed(4), labels });
        } catch (e) {
            results.push({ path: p, error: e.message });
        }
    }

    console.log(JSON.stringify(results));
}

main().catch((e) => {
    console.log(JSON.stringify({ fatal: e.message }));
    process.exit(1);
});
