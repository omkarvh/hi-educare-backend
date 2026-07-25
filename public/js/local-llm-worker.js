/**
 * Local LLM Web Worker (ES Module)
 * 
 * Supports:
 * - LaMini-Flan-T5 (Instruction Tuned via text2text-generation)
 * - GPT-2 (Fallback via text-generation)
 */

const LOCAL_MODELS = {
    'lamini-t5-248m': {
        name: 'LaMini-Flan-T5 (248M)',
        modelId: 'Xenova/LaMini-Flan-T5-248M',
        size: '~300MB',
        task: 'text2text-generation',
    },
    'gpt2': {
        name: 'GPT-2',
        modelId: 'Xenova/gpt2',
        size: '~500MB',
        task: 'text-generation',
    }
};

let pipeline = null;
let currentModelConfig = null;
let transformers = null;

self.onmessage = async function (e) {
    const { type, data } = e.data;

    switch (type) {
        case 'load':
            await loadModel(data.modelKey);
            break;
        case 'generate':
            await generateText(data.prompt, data.systemPrompt, data.options);
            break;
        case 'unload':
            unloadModel();
            break;
    }
};

async function loadTransformers() {
    if (transformers) return transformers;

    self.postMessage({ type: 'status', status: 'loading', message: 'Loading Transformers.js...' });

    const module = await import('https://cdn.jsdelivr.net/npm/@xenova/transformers@2.17.2');
    transformers = module;
    transformers.env.allowLocalModels = false;
    transformers.env.useBrowserCache = true;

    return transformers;
}

async function loadModel(modelKey) {
    const modelConfig = LOCAL_MODELS[modelKey];
    if (!modelConfig) {
        self.postMessage({ type: 'error', error: `Unknown model: ${modelKey}` });
        return;
    }

    try {
        const startTime = performance.now();
        await loadTransformers();

        self.postMessage({ type: 'status', status: 'loading', message: `Downloading ${modelConfig.name}...` });

        pipeline = await transformers.pipeline(modelConfig.task, modelConfig.modelId, {
            progress_callback: (progress) => {
                if (progress.status === 'progress') {
                    self.postMessage({
                        type: 'progress',
                        progress: Math.round(progress.progress),
                        file: progress.file,
                    });
                }
            },
        });

        const loadTime = ((performance.now() - startTime) / 1000).toFixed(1);
        currentModelConfig = modelConfig;

        self.postMessage({
            type: 'ready',
            model: modelKey,
            modelName: modelConfig.name,
            loadTime: loadTime,
        });

    } catch (error) {
        console.error('Model load error:', error);
        self.postMessage({ type: 'error', error: error.message });
    }
}

async function generateText(userPrompt, systemPrompt = '', options = {}) {
    if (!pipeline) {
        self.postMessage({ type: 'error', error: 'Model not loaded' });
        return;
    }

    const mergedOptions = {
        max_new_tokens: 256,
        temperature: 0.1, // Lower temperature for more deterministic tool calling
        do_sample: false, // Greedy search for better instruction following
        repetition_penalty: 1.2,
        ...options
    };

    try {
        self.postMessage({ type: 'generating', message: 'Thinking...' });
        const startTime = performance.now();

        let input;

        // Handle input format based on model type
        if (currentModelConfig.task === 'text2text-generation') {
            // T5 Prompt Engineering:
            // "Instruction: <system prompt> Input: <user prompt>"
            input = `Instruction: ${systemPrompt} Input: ${userPrompt}`;
        } else {
            // GPT-2 Fallback
            input = `System: ${systemPrompt}\nUser: ${userPrompt}\nAssistant:`;
        }

        const output = await pipeline(input, {
            max_new_tokens: mergedOptions.max_new_tokens,
            temperature: mergedOptions.temperature,
            do_sample: mergedOptions.do_sample,
            repetition_penalty: mergedOptions.repetition_penalty,
        });

        const inferenceTime = ((performance.now() - startTime) / 1000).toFixed(2);

        let generatedText = '';
        if (Array.isArray(output) && output[0] && output[0].generated_text) {
            generatedText = output[0].generated_text;

            // Cleanup NOT needed for T5 (text2text), only for decoder models
            if (currentModelConfig.task === 'text-generation' && generatedText.startsWith(input)) {
                generatedText = generatedText.slice(input.length).trim();
            }
        }

        self.postMessage({
            type: 'result',
            text: generatedText,
            inferenceTime: inferenceTime,
            tokensGenerated: generatedText.split(/\s+/).length,
        });

    } catch (error) {
        console.error('Generation error:', error);
        self.postMessage({ type: 'error', error: error.message });
    }
}

function unloadModel() {
    pipeline = null;
    currentModelConfig = null;
    self.postMessage({ type: 'unloaded' });
}
