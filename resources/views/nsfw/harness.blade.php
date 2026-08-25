<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>NSFW scan harness</title>
    {{-- Self-contained NSFWJS (bundles TensorFlow.js). Same asset the browser
         engine uses — so the headless-Chrome engine has no version hazard. --}}
    <script src="{{ asset('local-cdn-cache/nsfwjs.min.js') }}"></script>
</head>
<body>
<script>
// This page is driven by App\Services\Nsfw\NsfwChromeEngine over CDP. It loads
// the model once, then exposes __nsClassify(dataUrl) which stores a JSON verdict
// on window.__nsResult for the PHP side to poll. No data is fetched or posted
// from here — the PHP engine feeds images in and reads verdicts out.
window.__nsReady = false;
window.__nsErr = null;
window.__nsResult = null;
window.__nsModel = null;

(async function () {
    try {
        window.__nsModel = await nsfwjs.load('/models/nsfw/model.json', { size: 224 });
        window.__nsReady = true;
    } catch (e) {
        window.__nsErr = String((e && e.message) || e);
    }
})();

window.__nsClassify = function (dataUrl) {
    window.__nsResult = null;
    var img = new Image();
    img.onload = async function () {
        try {
            var preds = await window.__nsModel.classify(img);
            var labels = {};
            preds.forEach(function (x) { labels[x.className] = +x.probability.toFixed(4); });
            var unsafe = Math.min(1, (labels.Porn || 0) + (labels.Hentai || 0) + (labels.Sexy || 0) * 0.6);
            window.__nsResult = JSON.stringify({ unsafe: +unsafe.toFixed(4), labels: labels });
        } catch (e) {
            window.__nsResult = JSON.stringify({ error: String((e && e.message) || e) });
        }
    };
    img.onerror = function () { window.__nsResult = JSON.stringify({ error: 'image decode failed' }); };
    img.src = dataUrl;
    return true;
};
</script>
</body>
</html>
