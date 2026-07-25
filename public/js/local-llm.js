/**
 * Local LLM Engine with Hybrid AI Architecture
 * 
 * Browser-based AI with Laravel API integration.
 * Uses tag-based tool calling to fetch real school data.
 * 
 * @version 3.0.0
 */

// Available models - CONFIRMED WORKING
const LOCAL_MODELS = {
    'lamini-t5-248m': {
        name: 'LaMini-Flan-T5 (248M)',
        modelId: 'Xenova/LaMini-Flan-T5-248M',
        size: '~300MB',
        description: 'Instruction Tuned - Smarter than GPT-2',
    },
    'gpt2': {
        name: 'GPT-2 (Fallback)',
        modelId: 'Xenova/gpt2',
        size: '~500MB',
        description: 'Basic text completion',
    }
};

const DEFAULT_MODEL = 'lamini-t5-248m';

// Tool definitions for the AI
const AI_TOOLS = {
    'attendance_today': {
        endpoint: '/api/v1/ai/attendance/today',
        description: 'Get today\'s attendance summary',
    },
    'fee_summary': {
        endpoint: '/api/v1/ai/fees/summary',
        description: 'Get fee collection summary',
    },
    'student_stats': {
        endpoint: '/api/v1/ai/students/stats',
        description: 'Get student enrollment statistics',
    },
    'school_info': {
        endpoint: '/api/v1/ai/school-info',
        description: 'Get school information',
    },
    'search_kb': {
        endpoint: '/api/v1/ai/kb/search',
        description: 'Search knowledge base',
        hasParam: true,
    },
};

class LocalLLM {
    constructor() {
        this.worker = null;
        this.isLoading = false;
        this.isReady = false;
        this.currentModelId = null;
        this.loadProgress = 0;
        this.callbacks = {};
        this.pendingResolve = null;
        this.pendingReject = null;
        this.userContext = null;
        this.csrfToken = null;
    }

    /**
     * Set user context from Laravel
     */
    setUserContext(context, csrfToken) {
        this.userContext = context;
        this.csrfToken = csrfToken;
    }

    /**
     * Build system prompt with tools and context
     */
    buildSystemPrompt() {
        const ctx = this.userContext || {};

        // T5 works best with direct instructions and examples
        return `You are an AI assistant for ${ctx.school_name || 'School'}.
Your goal is to help ${ctx.user_name} (${ctx.user_role}).

AVAILABLE TOOLS:
- <TOOL>attendance_today</TOOL>: Get today's attendance
- <TOOL>fee_summary</TOOL>: Get fee collection stats
- <TOOL>student_stats</TOOL>: Get total student count
- <TOOL>school_info</TOOL>: Get school address/contact
- <TOOL>search_kb:QUERY</TOOL>: Search help articles

EXAMPLES:
User: How is attendance today?
Assistant: <TOOL>attendance_today</TOOL>

User: How much fees collected?
Assistant: <TOOL>fee_summary</TOOL>

User: How many students are there?
Assistant: <TOOL>student_stats</TOOL>

User: Search for holiday list
Assistant: <TOOL>search_kb:holiday list</TOOL>

User: Good morning
Assistant: Good morning! How can I help you?

INSTRUCTIONS:
- If the user asks for data, OUTPUT ONLY THE TOOL TAG.
- If the user says hello, reply naturally.
- Do not make up facts. Use tools.`;
    }

    /**
     * Initialize the Web Worker
     */
    initWorker() {
        if (this.worker) return;

        const workerPath = '/js/local-llm-worker.js';
        this.worker = new Worker(workerPath, { type: 'module' });

        this.worker.onmessage = (e) => {
            this.handleWorkerMessage(e.data);
        };

        this.worker.onerror = (error) => {
            console.error('Worker error:', error);
            if (this.callbacks.onError) {
                this.callbacks.onError(error);
            }
            if (this.pendingReject) {
                this.pendingReject(error);
                this.pendingResolve = null;
                this.pendingReject = null;
            }
        };
    }

    /**
     * Handle messages from the worker
     */
    handleWorkerMessage(data) {
        switch (data.type) {
            case 'progress':
                this.loadProgress = data.progress;
                if (this.callbacks.onProgress) {
                    this.callbacks.onProgress(data);
                }
                break;

            case 'status':
                if (this.callbacks.onStatus) {
                    this.callbacks.onStatus(data.message);
                }
                break;

            case 'ready':
                this.isLoading = false;
                this.isReady = true;
                this.currentModelId = data.model;
                if (this.callbacks.onReady) {
                    this.callbacks.onReady(data);
                }
                if (this.pendingResolve) {
                    this.pendingResolve(true);
                    this.pendingResolve = null;
                    this.pendingReject = null;
                }
                break;

            case 'generating':
                if (this.callbacks.onGenerating) {
                    this.callbacks.onGenerating(data.message);
                }
                break;

            case 'result':
                this.handleGenerationResult(data);
                break;

            case 'error':
                this.isLoading = false;
                if (this.callbacks.onError) {
                    this.callbacks.onError(new Error(data.error));
                }
                if (this.pendingReject) {
                    this.pendingReject(new Error(data.error));
                    this.pendingResolve = null;
                    this.pendingReject = null;
                }
                break;
        }
    }

    /**
     * Handle generation result - check for tool calls
     */
    async handleGenerationResult(data) {
        const text = data.text || '';

        // Check for tool calls
        const toolMatch = text.match(/<TOOL>([^<]+)<\/TOOL>/);

        if (toolMatch) {
            const toolCall = toolMatch[1];
            console.log('Tool call detected:', toolCall);

            // Execute tool and get data
            const toolData = await this.executeToolCall(toolCall);

            if (toolData) {
                // Re-run with tool data
                await this.generateWithToolData(this.lastPrompt, toolData);
                return;
            }
        }

        // No tool call or tool failed, return result
        if (this.pendingResolve) {
            this.pendingResolve({
                text: text,
                inferenceTime: data.inferenceTime,
                tokensGenerated: data.tokensGenerated,
            });
            this.pendingResolve = null;
            this.pendingReject = null;
        }
    }

    /**
     * Execute a tool call via Laravel API
     */
    async executeToolCall(toolCall) {
        try {
            let endpoint;
            let params = '';

            // Check if tool has parameter (e.g., search_kb:query)
            if (toolCall.includes(':')) {
                const [toolName, param] = toolCall.split(':');
                const tool = AI_TOOLS[toolName];
                if (tool && tool.hasParam) {
                    endpoint = `${tool.endpoint}?q=${encodeURIComponent(param)}`;
                }
            } else {
                const tool = AI_TOOLS[toolCall];
                if (tool) {
                    endpoint = tool.endpoint;
                }
            }

            if (!endpoint) {
                console.warn('Unknown tool:', toolCall);
                return null;
            }

            console.log('Calling API:', endpoint);

            const response = await fetch(endpoint, {
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken || '',
                },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error(`API error: ${response.status}`);
            }

            const json = await response.json();
            return json.data || json;

        } catch (error) {
            console.error('Tool execution error:', error);
            return null;
        }
    }

    /**
     * Re-generate with tool data injected
     */
    async generateWithToolData(originalPrompt, toolData) {
        const dataPrompt = `The system retrieved this data: ${JSON.stringify(toolData)}

Based on this data, answer the user's question: "${originalPrompt}"

Provide a helpful, natural response.`;

        this.worker.postMessage({
            type: 'generate',
            data: {
                prompt: dataPrompt,
                systemPrompt: this.buildSystemPrompt(),
                options: { max_new_tokens: 150 }
            }
        });
    }

    /**
     * Check WebGPU availability
     */
    static async isWebGPUAvailable() {
        if (!navigator.gpu) return false;
        try {
            const adapter = await navigator.gpu.requestAdapter();
            return !!adapter;
        } catch (e) {
            return false;
        }
    }

    /**
     * Check if model is cached
     */
    async isModelCached(modelKey = DEFAULT_MODEL) {
        const cacheKey = `transformers-cache-${modelKey}`;
        return localStorage.getItem(cacheKey) === 'cached';
    }

    /**
     * Get model info
     */
    getModelInfo(modelKey = DEFAULT_MODEL) {
        return LOCAL_MODELS[modelKey] || null;
    }

    /**
     * Get all available models
     */
    getAvailableModels() {
        return LOCAL_MODELS;
    }

    /**
     * Load the model
     */
    async loadModel(modelKey = DEFAULT_MODEL, callbacks = {}) {
        if (this.isLoading) {
            console.warn('Model is already loading');
            return;
        }

        this.callbacks = callbacks;
        this.isLoading = true;
        this.loadProgress = 0;

        this.initWorker();

        return new Promise((resolve, reject) => {
            this.pendingResolve = resolve;
            this.pendingReject = reject;

            this.worker.postMessage({
                type: 'load',
                data: { modelKey }
            });
        });
    }

    /**
     * Generate response with hybrid tool calling
     */
    async generate(prompt, options = {}) {
        if (!this.isReady || !this.worker) {
            throw new Error('Model not loaded. Call loadModel() first.');
        }

        this.lastPrompt = prompt;

        // ── HYBRID APPROACH: Regex Intent Detection ──
        // Small models struggle with zero-shot tool calling.
        // We use regex to guarantee tool execution for common queries.

        const lowerPrompt = prompt.toLowerCase();
        let detectedTool = null;

        if (lowerPrompt.includes('attendance') || lowerPrompt.includes('present') || lowerPrompt.includes('absent')) {
            detectedTool = 'attendance_today';
        } else if (lowerPrompt.includes('fee') || lowerPrompt.includes('collection') || lowerPrompt.includes('due') || lowerPrompt.includes('pending')) {
            detectedTool = 'fee_summary';
        } else if (lowerPrompt.includes('student') || lowerPrompt.includes('enroll') || lowerPrompt.includes('total')) {
            detectedTool = 'student_stats';
        } else if (lowerPrompt.includes('school') || lowerPrompt.includes('address') || lowerPrompt.includes('contact')) {
            detectedTool = 'school_info';
        } else if (lowerPrompt.includes('search') || lowerPrompt.includes('find') || lowerPrompt.includes('kb')) {
            // Extract query for search
            const query = prompt.replace(/(search|find|show me|look for)/gi, '').trim();
            if (query.length > 2) {
                detectedTool = `search_kb:${query}`;
            }
        }

        // If tool detected, execute immediately without asking LLM first
        if (detectedTool) {
            console.log('⚡ Fast Intent Detected:', detectedTool);
            if (this.callbacks.onStatus) this.callbacks.onStatus('Gathering data...');

            const toolData = await this.executeToolCall(detectedTool);

            if (toolData) {
                // Now ask LLM to summarize the data
                return this.generateWithToolData(prompt, toolData); // Return the promise from this
            }
        }

        // Fallback to normal LLM generation if no tool matches
        return new Promise((resolve, reject) => {
            this.pendingResolve = resolve;
            this.pendingReject = reject;

            this.worker.postMessage({
                type: 'generate',
                data: {
                    prompt: prompt,
                    systemPrompt: this.buildSystemPrompt(),
                    options: options
                }
            });
        });
    }

    /**
     * Re-generate with tool data injected
     */
    async generateWithToolData(originalPrompt, toolData) {
        // T5 Summarization Prompt - Extremely Simple
        const dataStr = JSON.stringify(toolData);
        // T5 is a text-to-text model. We give it a specific task.
        const dataPrompt = `Task: Answer the question using the data.
Data: ${dataStr}
Question: ${originalPrompt}
Answer:`;

        return new Promise((resolve, reject) => {
            this.pendingResolve = resolve;
            this.pendingReject = reject;

            this.worker.postMessage({
                type: 'generate',
                data: {
                    prompt: dataPrompt,
                    systemPrompt: "", // No system prompt for summarization to avoid leakage
                    options: {
                        max_new_tokens: 100,
                        temperature: 0.1,
                        do_sample: false
                    }
                }
            });
        });
    }
    unload() {
        if (this.worker) {
            this.worker.postMessage({ type: 'unload' });
        }
        this.isReady = false;
        this.currentModelId = null;
    }

    /**
     * Terminate worker
     */
    terminate() {
        if (this.worker) {
            this.worker.terminate();
            this.worker = null;
        }
        this.isReady = false;
        this.isLoading = false;
    }
}

// Create singleton
window.localLLM = new LocalLLM();

if (typeof module !== 'undefined' && module.exports) {
    module.exports = { LocalLLM, LOCAL_MODELS, AI_TOOLS };
}
