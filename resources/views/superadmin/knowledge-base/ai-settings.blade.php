@extends('adminlte::page')
@section('title', 'AI Assistant Settings')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0"><i class="fas fa-robot mr-1" style="color: var(--tpl-primary);"></i> AI Assistant Settings</h3>
        <small class="text-muted">Configure the knowledge base AI chat assistant</small>
    </div>
    <a href="{{ route('superadmin.knowledge-base.articles.index') }}" class="btn tpl-btn-ghost">
        <i class="fas fa-arrow-left mr-1"></i> Back to KB
    </a>
</div>
@stop

@section('content')

@include('partials.demo-settings-lock')

<div class="row tpl-form">
    <div class="col-lg-8">
        <form action="{{ route('superadmin.knowledge-base.ai-settings.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            {{-- Enable/Disable --}}
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <h3 class="tpl-card-title"><i class="fas fa-power-off"></i> AI Status</h3>
                </div>
                <div class="tpl-card-body">
                    <label class="d-block mb-2">Enable AI Assistant</label>
                    <label class="tpl-switch-row mb-0">
                        <span class="tpl-switch">
                            <input type="hidden" name="ai_enabled" value="false">
                            <input type="checkbox" id="ai_enabled" name="ai_enabled" value="true"
                                   {{ $settings['ai_enabled'] === 'true' || $settings['ai_enabled'] === '1' ? 'checked' : '' }}>
                            <span class="slider"></span>
                        </span>
                        <span>When enabled, school admins can use the AI chat assistant</span>
                    </label>
                </div>
            </div>

            {{-- AI Mode --}}
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <h3 class="tpl-card-title"><i class="fas fa-cogs"></i> AI Provider</h3>
                </div>
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label>AI Mode</label>
                        <select name="ai_mode" class="form-control" id="ai_mode">
                            <option value="intent" {{ $settings['ai_mode'] === 'intent' ? 'selected' : '' }}>
                                🧠 Smart Query Mode (Zero-AI / Free)
                            </option>
                            <option value="ollama" {{ $settings['ai_mode'] === 'ollama' ? 'selected' : '' }}>
                                🦙 Ollama (Self-Hosted / Local API)
                            </option>
                            <option value="gemini" {{ $settings['ai_mode'] === 'gemini' ? 'selected' : '' }}>
                                🔵 Google Gemini (Paid API)
                            </option>
                            <option value="chatgpt" {{ $settings['ai_mode'] === 'chatgpt' ? 'selected' : '' }}>
                                🟢 OpenAI ChatGPT (Paid API)
                            </option>
                        </select>
                        <small class="form-text text-muted">
                            <strong>Smart Query Mode:</strong> Pure database queries (no API key needed).<br>
                            <strong>Ollama:</strong> AI runs on your own server (free API, private).<br>
                            <strong>Gemini/ChatGPT:</strong> AI runs via cloud endpoint (faster, costs money).
                        </small>
                    </div>

                    <div class="form-group" id="api_key_group">
                        <label>API Key</label>
                        <div class="input-group">
                            <input type="password" class="form-control" name="ai_api_key" id="ai_api_key"
                                   placeholder="{{ $settings['ai_api_key_masked'] ?: 'Enter API Key' }}"
                                   value="">
                            <div class="input-group-append">
                                <button type="button" class="btn tpl-btn-ghost" onclick="toggleKeyVisibility()">
                                    <i class="fas fa-eye" id="eye_icon"></i>
                                </button>
                            </div>
                        </div>
                        @if($settings['ai_api_key_masked'])
                            <small class="d-block mt-1" style="color: var(--tpl-green);"><i class="fas fa-check-circle"></i> Key configured: {{ $settings['ai_api_key_masked'] }}</small>
                        @else
                            <small class="d-block mt-1" style="color: var(--tpl-amber);"><i class="fas fa-exclamation-triangle"></i> No API key configured</small>
                        @endif
                        <small class="form-text text-muted">Leave blank to keep the existing key.</small>
                    </div>

                    <div class="form-group" id="model_group">
                        <label>Model</label>
                        <select name="ai_model" class="form-control" id="ai_model">
                            <optgroup label="Google Gemini">
                                <option value="gemini-1.5-flash" {{ $settings['ai_model'] === 'gemini-1.5-flash' ? 'selected' : '' }}>Gemini 1.5 Flash (Fast & Cheap)</option>
                                <option value="gemini-1.5-pro" {{ $settings['ai_model'] === 'gemini-1.5-pro' ? 'selected' : '' }}>Gemini 1.5 Pro (Smarter)</option>
                                <option value="gemini-2.0-flash" {{ $settings['ai_model'] === 'gemini-2.0-flash' ? 'selected' : '' }}>Gemini 2.0 Flash (Latest)</option>
                            </optgroup>
                            <optgroup label="OpenAI ChatGPT">
                                <option value="gpt-4o-mini" {{ $settings['ai_model'] === 'gpt-4o-mini' ? 'selected' : '' }}>GPT-4o Mini (Fast & Cheap)</option>
                                <option value="gpt-4o" {{ $settings['ai_model'] === 'gpt-4o' ? 'selected' : '' }}>GPT-4o (Smarter)</option>
                            </optgroup>
                        </select>
                    </div>

                    <div id="ollama_group" style="display: none;">
                        <div class="form-group pt-3 mt-2" style="border-top: 1px solid var(--tpl-line);">
                            <label>Ollama API URL</label>
                            <input type="text" class="form-control" name="ai_ollama_url" id="ai_ollama_url"
                                   placeholder="http://127.0.0.1:11434"
                                   value="{{ $settings['ai_ollama_url'] ?? 'http://127.0.0.1:11434' }}">
                            <small class="form-text text-muted">The base URL of your Ollama instance (e.g. <code>http://127.0.0.1:11434</code>).</small>
                        </div>
                        <div class="form-group">
                            <label>Ollama Model Name</label>
                            <input type="text" class="form-control" name="ai_ollama_model" id="ai_ollama_model"
                                   placeholder="llama3.2"
                                   value="{{ $settings['ai_ollama_model'] ?? 'llama3.2' }}">
                            <small class="form-text text-muted">The specific model identifier to run (e.g. <code>llama3.2</code>, <code>mistral</code>, <code>deepseek-r1</code>).</small>
                        </div>
                    </div>

                    <div id="intent_group" style="display: none;">
                        <div class="tpl-banner mb-0">
                            <strong><i class="fas fa-info-circle"></i> How it works</strong><br>
                            Smart Query Mode (Intent Engine) reads user questions like "Compare class 1A and 1B attendance", extracts the parameters, and runs <strong>pure database queries</strong> to generate a formatted response.<br><br>
                            It costs <strong>nothing</strong> to run and requires no API key.
                        </div>

                        <div class="form-group pt-3 mt-3" style="border-top: 1px solid var(--tpl-line);">
                            <label class="d-block mb-2">Fallback to AI for Unknown Queries</label>
                            <label class="tpl-switch-row mb-0">
                                <span class="tpl-switch">
                                    <input type="hidden" name="ai_intent_fallback" value="false">
                                    <input type="checkbox" id="ai_intent_fallback" name="ai_intent_fallback" value="true"
                                           {{ ($settings['ai_intent_fallback'] ?? 'false') === 'true' ? 'checked' : '' }}>
                                    <span class="slider"></span>
                                </span>
                                <span>If the Intent Engine cannot understand a question, send it to a real AI model.</span>
                            </label>
                        </div>

                        <div class="form-group mt-3" id="intent_fallback_mode_group" style="display: none;">
                            <label>Fallback AI Provider</label>
                            <select name="ai_intent_fallback_mode" class="form-control" style="max-width: 300px;">
                                <option value="gemini" {{ ($settings['ai_intent_fallback_mode'] ?? 'gemini') === 'gemini' ? 'selected' : '' }}>Google Gemini (Requires API Key)</option>
                                <option value="chatgpt" {{ ($settings['ai_intent_fallback_mode'] ?? 'gemini') === 'chatgpt' ? 'selected' : '' }}>OpenAI ChatGPT (Requires API Key)</option>
                                <option value="ollama" {{ ($settings['ai_intent_fallback_mode'] ?? 'gemini') === 'ollama' ? 'selected' : '' }}>Ollama (Local API)</option>
                            </select>
                            <small class="form-text text-muted">This AI will only be called when the Intent Engine fails to classify a user's intent.</small>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Branding --}}
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <h3 class="tpl-card-title"><i class="fas fa-palette"></i> Chatbot Branding</h3>
                </div>
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label>Chatbot Name</label>
                        <input type="text" class="form-control" name="ai_chatbot_name"
                               value="{{ $settings['ai_chatbot_name'] }}" placeholder="AI Assistant"
                               maxlength="50" style="max-width: 350px;">
                        <small class="form-text text-muted">This name appears in the chatbot header, floating button, and welcome screen. E.g. "Smart AI", "SchoolBot", "Edu Assistant"</small>
                    </div>
                    <div class="form-group">
                        <label>Chatbot Icon (Font Awesome class)</label>
                        <div class="input-group" style="max-width: 350px;">
                            <div class="input-group-prepend">
                                <span class="input-group-text" id="icon-preview"><i class="{{ $settings['ai_chatbot_icon'] }}"></i></span>
                            </div>
                            <input type="text" class="form-control" name="ai_chatbot_icon" id="ai_chatbot_icon"
                                   value="{{ $settings['ai_chatbot_icon'] }}" placeholder="fas fa-robot">
                        </div>
                        <small class="form-text text-muted">
                            Enter a Font Awesome icon class. Examples: <code>fas fa-robot</code>, <code>fas fa-brain</code>, <code>fas fa-comment-dots</code>, <code>fas fa-graduation-cap</code><br>
                            <a href="https://fontawesome.com/v5/search" target="_blank"><i class="fas fa-external-link-alt"></i> Browse icons</a>
                        </small>
                    </div>

                    {{-- Logo Upload --}}
                    <div class="form-group mb-0">
                        <label>Chatbot Logo (Avatar Image)</label>
                        @if(!empty($settings['ai_chatbot_logo']))
                            <div class="mb-2 d-flex align-items-center">
                                <img src="{{ \App\Support\Media::url($settings['ai_chatbot_logo']) }}" alt="Chatbot Logo"
                                     style="width: 48px; height: 48px; object-fit: cover; border-radius: 12px; border: 2px solid var(--tpl-border);">
                                <span class="ml-2 small" style="color: var(--tpl-green);"><i class="fas fa-check-circle"></i> Logo uploaded</span>
                                <label class="ml-3 mb-0 small" style="cursor:pointer; color: var(--tpl-red);">
                                    <input type="checkbox" name="remove_logo" value="1" class="mr-1">
                                    Remove logo
                                </label>
                            </div>
                        @endif
                        <div class="custom-file" style="max-width: 350px;">
                            <input type="file" class="custom-file-input" id="ai_chatbot_logo" name="ai_chatbot_logo"
                                   accept="image/png,image/jpeg,image/svg+xml,image/webp">
                            <label class="custom-file-label" for="ai_chatbot_logo">Choose image...</label>
                        </div>
                        <small class="form-text text-muted">
                            Upload a custom logo/avatar for the chatbot. Max 512KB. PNG, JPG, SVG, or WebP.<br>
                            When set, this replaces the Font Awesome icon in the chatbot avatar.
                        </small>
                    </div>
                </div>
            </div>

            {{-- Floating Button Settings --}}
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <h3 class="tpl-card-title"><i class="fas fa-comment-dots"></i> Floating Chatbot Button</h3>
                </div>
                <div class="tpl-card-body">
                    <p class="text-muted small mb-3">Control whether the floating chatbot button appears on the Knowledge Base pages for each portal.</p>

                    <div class="form-group">
                        <label class="tpl-switch-row mb-1">
                            <span class="tpl-switch">
                                <input type="hidden" name="ai_fab_parent" value="false">
                                <input type="checkbox" id="ai_fab_parent" name="ai_fab_parent" value="true"
                                       {{ $settings['ai_fab_parent'] === 'true' || $settings['ai_fab_parent'] === '1' ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </span>
                            <span><i class="fas fa-user-graduate mr-1" style="color: var(--tpl-blue);"></i> Show on <strong>Parent/Student Portal</strong></span>
                        </label>
                        <small class="form-text text-muted" style="margin-left: 48px;">Floating button on parent Knowledge Base pages</small>
                    </div>

                    <div class="form-group mb-0">
                        <label class="tpl-switch-row mb-1">
                            <span class="tpl-switch">
                                <input type="hidden" name="ai_fab_school" value="false">
                                <input type="checkbox" id="ai_fab_school" name="ai_fab_school" value="true"
                                       {{ $settings['ai_fab_school'] === 'true' || $settings['ai_fab_school'] === '1' ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </span>
                            <span><i class="fas fa-school mr-1" style="color: var(--tpl-primary);"></i> Show on <strong>School Admin Portal</strong></span>
                        </label>
                        <small class="form-text text-muted" style="margin-left: 48px;">Floating button on school admin Knowledge Base pages</small>
                    </div>
                </div>
            </div>

            {{-- AI Generation Config --}}
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <h3 class="tpl-card-title"><i class="fas fa-sliders-h"></i> AI Generation Config</h3>
                </div>
                <div class="tpl-card-body">
                    <p class="text-muted small mb-3">Fine-tune how the AI generates responses. These values were previously hardcoded.</p>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Temperature <span class="badge tpl-chip is-indigo">{{ $settings['ai_temperature'] }}</span></label>
                                <input type="range" class="custom-range" name="ai_temperature" id="ai_temperature"
                                       value="{{ $settings['ai_temperature'] }}" min="0" max="2" step="0.1"
                                       oninput="this.previousElementSibling.querySelector('.badge').textContent = this.value">
                                <small class="form-text text-muted">
                                    <strong>0.0:</strong> Deterministic, factual &nbsp;|&nbsp;
                                    <strong>0.9:</strong> Balanced (default) &nbsp;|&nbsp;
                                    <strong>2.0:</strong> Creative, varied
                                </small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Max Output Tokens</label>
                                <input type="number" class="form-control" name="ai_max_tokens"
                                       value="{{ $settings['ai_max_tokens'] }}" min="256" max="32768" style="max-width: 180px;">
                                <small class="form-text text-muted">Maximum words in AI response. Default: 8192</small>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-md-0">
                                <label>API Timeout (seconds)</label>
                                <input type="number" class="form-control" name="ai_timeout"
                                       value="{{ $settings['ai_timeout'] }}" min="10" max="120" style="max-width: 120px;">
                                <small class="form-text text-muted">How long to wait for AI response. Default: 30s</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-0">
                                <label>Context Messages</label>
                                <input type="number" class="form-control" name="ai_context_messages"
                                       value="{{ $settings['ai_context_messages'] }}" min="2" max="50" style="max-width: 120px;">
                                <small class="form-text text-muted">Previous messages included in context. Default: 10</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Default Token Limits --}}
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <h3 class="tpl-card-title"><i class="fas fa-coins"></i> Default Token Limits (Per Day)</h3>
                </div>
                <div class="tpl-card-body">
                    <p class="text-muted small mb-3">
                        Set daily token limits per user type. These apply globally when no specific limit is configured.
                        <br><strong>Tip:</strong> 1,000 tokens ≈ 750 words of conversation.
                    </p>
                    <div class="row">
                        <div class="col-md-6 col-lg-3">
                            <div class="form-group">
                                <label><i class="fas fa-user-graduate" style="color: var(--tpl-primary);"></i> Students</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="ai_default_limit_student"
                                           value="{{ $settings['ai_default_limit_student'] }}" min="0" max="1000000">
                                    <div class="input-group-append"><span class="input-group-text">tokens</span></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-3">
                            <div class="form-group">
                                <label><i class="fas fa-user-friends" style="color: var(--tpl-blue);"></i> Parents</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="ai_default_limit_parent"
                                           value="{{ $settings['ai_default_limit_parent'] }}" min="0" max="1000000">
                                    <div class="input-group-append"><span class="input-group-text">tokens</span></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-3">
                            <div class="form-group">
                                <label><i class="fas fa-chalkboard-teacher" style="color: var(--tpl-green);"></i> Teachers</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="ai_default_limit_teacher"
                                           value="{{ $settings['ai_default_limit_teacher'] }}" min="0" max="1000000">
                                    <div class="input-group-append"><span class="input-group-text">tokens</span></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-3">
                            <div class="form-group">
                                <label><i class="fas fa-user-shield" style="color: var(--tpl-red);"></i> Admins</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="ai_default_limit_admin"
                                           value="{{ $settings['ai_default_limit_admin'] }}" min="0" max="1000000">
                                    <div class="input-group-append"><span class="input-group-text">tokens</span></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tpl-banner mb-0">
                        <i class="fas fa-info-circle"></i>
                        Set to <strong>0</strong> for unlimited usage. Schools can override these in their own settings.
                    </div>
                </div>
            </div>

            {{-- Rate Limiting --}}
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <h3 class="tpl-card-title"><i class="fas fa-tachometer-alt"></i> Rate Limiting</h3>
                </div>
                <div class="tpl-card-body">
                    <div class="form-group mb-0">
                        <label>Max Requests Per User Per Day</label>
                        <input type="number" class="form-control" name="ai_rate_limit"
                               value="{{ $settings['ai_rate_limit'] }}" min="1" max="1000" style="max-width: 200px;">
                        <small class="form-text text-muted">Limits how many AI requests each user can make per day (paid mode only).</small>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn tpl-btn-primary btn-lg mb-4">
                <i class="fas fa-save mr-1"></i> Save Settings
            </button>
        </form>
    </div>

    <div class="col-lg-4">
        {{-- AI Assistant Preview --}}
        <div class="tpl-preview-card mb-3">
            @if(!empty($settings['ai_chatbot_logo']))
                <img src="{{ \App\Support\Media::url($settings['ai_chatbot_logo']) }}" alt="Bot"
                     style="width: 48px; height: 48px; object-fit: cover; border-radius: 12px; border: 2px solid rgba(255,255,255,0.1);">
            @else
                <i class="{{ $settings['ai_chatbot_icon'] }} fa-2x" style="color: #60a5fa;"></i>
            @endif
            <h6 class="text-white mt-2 mb-1">{{ $settings['ai_chatbot_name'] }}</h6>
            <span class="tpl-chip {{ $settings['ai_enabled'] === 'true' ? 'is-green' : 'is-muted' }}">
                {{ $settings['ai_enabled'] === 'true' ? '● Active' : '○ Disabled' }}
            </span>
        </div>

        {{-- Quick Start Guide --}}
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-head">
                <h3 class="tpl-card-title"><i class="fas fa-rocket"></i> Quick Start Guide</h3>
            </div>
            <div class="tpl-card-body">
                <ol class="pl-3 mb-0 small">
                    <li class="mb-2"><strong>Enable AI</strong> - Toggle the switch at the top</li>
                    <li class="mb-2"><strong>Get API Key</strong> - From <a href="https://aistudio.google.com/apikey" target="_blank">Google AI Studio</a></li>
                    <li class="mb-2"><strong>Paste Key</strong> - In the API Key field</li>
                    <li class="mb-2"><strong>Choose Model</strong> - Gemini 2.0 Flash recommended</li>
                    <li><strong>Save & Test</strong> - Try the chatbot!</li>
                </ol>
            </div>
        </div>

        {{-- Cost Estimation --}}
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-head">
                <h3 class="tpl-card-title"><i class="fas fa-calculator"></i> Cost Estimation</h3>
            </div>
            <div class="tpl-card-body">
                <table class="table table-sm table-borderless mb-2 small">
                    <tr><td>1 message ≈</td><td class="text-right"><strong>~500 tokens</strong></td></tr>
                    <tr><td>1,000 tokens ≈</td><td class="text-right"><strong>~750 words</strong></td></tr>
                    <tr style="border-top: 1px solid var(--tpl-line);"><td>Gemini Flash</td><td class="text-right" style="color: var(--tpl-green);">$0.075/1M tokens</td></tr>
                    <tr><td>Gemini Pro</td><td class="text-right" style="color: var(--tpl-amber);">$1.25/1M tokens</td></tr>
                    <tr><td>GPT-4o Mini</td><td class="text-right" style="color: var(--tpl-blue);">$0.15/1M tokens</td></tr>
                </table>
                <div class="tpl-banner is-warning mb-0" style="font-size: 12.5px;">
                    <i class="fas fa-lightbulb"></i>
                    <strong>Tip:</strong> 10,000 users × 10 msgs/day = ~$3.75/day with Gemini Flash
                </div>
            </div>
        </div>

        {{-- AI Capabilities --}}
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-head">
                <h3 class="tpl-card-title"><i class="fas fa-magic"></i> AI Capabilities</h3>
            </div>
            <div class="tpl-card-body small">
                <div class="d-flex align-items-center mb-2"><i class="fas fa-check-circle mr-2" style="color: var(--tpl-green);"></i> Search Knowledge Base articles</div>
                <div class="d-flex align-items-center mb-2"><i class="fas fa-check-circle mr-2" style="color: var(--tpl-green);"></i> Query attendance data</div>
                <div class="d-flex align-items-center mb-2"><i class="fas fa-check-circle mr-2" style="color: var(--tpl-green);"></i> Fee collection summaries</div>
                <div class="d-flex align-items-center mb-2"><i class="fas fa-check-circle mr-2" style="color: var(--tpl-green);"></i> Student statistics</div>
                <div class="d-flex align-items-center"><i class="fas fa-check-circle mr-2" style="color: var(--tpl-green);"></i> General school queries</div>
            </div>
        </div>

        {{-- Troubleshooting --}}
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-head">
                <h3 class="tpl-card-title"><i class="fas fa-bug"></i> Troubleshooting</h3>
            </div>
            <div class="tpl-card-body small">
                <p class="mb-2"><strong>Chatbot not appearing?</strong></p>
                <ul class="pl-3 mb-3">
                    <li>Check AI is enabled above</li>
                    <li>Enable at least one AI model</li>
                    <li>Enable FAB for the portal</li>
                </ul>
                <p class="mb-2"><strong>API errors?</strong></p>
                <ul class="pl-3 mb-0">
                    <li>Verify API key is correct</li>
                    <li>Check billing is active</li>
                    <li>Increase timeout if needed</li>
                </ul>
            </div>
        </div>

        {{-- Links --}}
        <div class="tpl-card no-hover">
            <div class="tpl-card-head">
                <h3 class="tpl-card-title"><i class="fas fa-link"></i> Useful Links</h3>
            </div>
            <div class="tpl-card-body">
                <a href="https://aistudio.google.com/apikey" target="_blank" class="btn tpl-btn-ghost btn-block mb-2">
                    <i class="fas fa-key mr-1"></i> Google AI Studio (API Keys)
                </a>
                <a href="https://platform.openai.com/api-keys" target="_blank" class="btn tpl-btn-ghost btn-block mb-2">
                    <i class="fas fa-key mr-1"></i> OpenAI Platform (API Keys)
                </a>
                <a href="{{ route('superadmin.ai-analytics.index') }}" class="btn tpl-btn-primary btn-block">
                    <i class="fas fa-chart-line mr-1"></i> View AI Analytics
                </a>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .tpl-switch-row { display: flex; align-items: center; gap: 10px; cursor: pointer; margin: 0; font-weight: 500; color: var(--tpl-text-2); }
    .tpl-switch-row strong { color: var(--tpl-text); }
    .tpl-preview-card {
        background: linear-gradient(135deg, #1f2937, #111827);
        border-radius: var(--tpl-radius); padding: 20px; text-align: center;
    }
    .tpl-chip.badge { font-size: .7rem; }
</style>
@stop

@section('js')
<script>
    function toggleKeyVisibility() {
        const input = document.getElementById('ai_api_key');
        const icon = document.getElementById('eye_icon');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    }

    document.getElementById('ai_mode').addEventListener('change', function () {
        const isOllama = this.value === 'ollama';
        const isIntent = this.value === 'intent';

        document.getElementById('api_key_group').style.display = (isOllama || isIntent) ? 'none' : 'block';
        document.getElementById('model_group').style.display = (isOllama || isIntent) ? 'none' : 'block';
        document.getElementById('ollama_group').style.display = isOllama ? 'block' : 'none';

        const intentGroup = document.getElementById('intent_group');
        if (intentGroup) {
            intentGroup.style.display = isIntent ? 'block' : 'none';
        }
    });

    document.getElementById('ai_intent_fallback')?.addEventListener('change', function() {
        document.getElementById('intent_fallback_mode_group').style.display = this.checked ? 'block' : 'none';
    });

    // Trigger on load
    document.getElementById('ai_mode').dispatchEvent(new Event('change'));
    if (document.getElementById('ai_intent_fallback')) {
        document.getElementById('ai_intent_fallback').dispatchEvent(new Event('change'));
    }

    // Live icon preview
    document.getElementById('ai_chatbot_icon')?.addEventListener('input', function () {
        const preview = document.getElementById('icon-preview');
        if (preview) preview.innerHTML = '<i class="' + this.value + '"></i>';
    });

    // File input label
    document.getElementById('ai_chatbot_logo')?.addEventListener('change', function () {
        const label = this.nextElementSibling;
        if (this.files.length > 0) {
            label.textContent = this.files[0].name;
        }
    });
</script>
@stop
