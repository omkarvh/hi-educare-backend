<?php

namespace App\Http\Controllers\SuperAdmin\KnowledgeBase;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

class AiSettingsController extends Controller
{
    /**
     * Display the AI configuration form.
     */
    public function index()
    {
        $settings = [
            // Core Settings
            'ai_enabled'            => $this->getSetting('ai_enabled', 'false'),
            'ai_mode'               => $this->getSetting('ai_mode', 'gemini'),
            'ai_api_key'            => $this->getSetting('ai_api_key', ''),
            'ai_model'              => $this->getSetting('ai_model', 'gemini-1.5-flash'),
            'ai_ollama_url'         => $this->getSetting('ai_ollama_url', 'http://127.0.0.1:11434'),
            'ai_ollama_model'       => $this->getSetting('ai_ollama_model', 'llama3.2'),
            'ai_rate_limit'         => $this->getSetting('ai_rate_limit', '50'),
            
            // Branding
            'ai_chatbot_name'       => $this->getSetting('ai_chatbot_name', 'AI Assistant'),
            'ai_chatbot_icon'       => $this->getSetting('ai_chatbot_icon', 'fas fa-robot'),
            'ai_chatbot_logo'       => $this->getSetting('ai_chatbot_logo', ''),
            'ai_fab_parent'         => $this->getSetting('ai_fab_parent', 'true'),
            'ai_fab_school'         => $this->getSetting('ai_fab_school', 'true'),
            
            // AI Generation Config (previously hardcoded)
            'ai_temperature'        => $this->getSetting('ai_temperature', '0.9'),
            'ai_max_tokens'         => $this->getSetting('ai_max_tokens', '8192'),
            'ai_timeout'            => $this->getSetting('ai_timeout', '30'),
            'ai_context_messages'   => $this->getSetting('ai_context_messages', '10'),
            
            // Default Token Limits per User Type
            'ai_default_limit_student' => $this->getSetting('ai_default_limit_student', '10000'),
            'ai_default_limit_parent'  => $this->getSetting('ai_default_limit_parent', '15000'),
            'ai_default_limit_teacher' => $this->getSetting('ai_default_limit_teacher', '25000'),
            'ai_default_limit_admin'   => $this->getSetting('ai_default_limit_admin', '50000'),
            
            // Intent Engine Settings
            'ai_intent_fallback'       => $this->getSetting('ai_intent_fallback', 'false'),
            'ai_intent_fallback_mode'  => $this->getSetting('ai_intent_fallback_mode', 'gemini'),
        ];

        // Mask API key for display
        if (!empty($settings['ai_api_key'])) {
            $key = $settings['ai_api_key'];
            $settings['ai_api_key_masked'] = substr($key, 0, 6) . '••••••••' . substr($key, -4);
        } else {
            $settings['ai_api_key_masked'] = '';
        }

        return view('superadmin.knowledge-base.ai-settings', compact('settings'));
    }

    /**
     * Save AI configuration.
     */
    public function update(Request $request)
    {
        $request->validate([
            // Core Settings
            'ai_enabled'            => 'required|in:true,false',
            'ai_mode'               => 'required|in:local,gemini,chatgpt,ollama,intent',
            'ai_api_key'            => 'nullable|string|max:256',
            'ai_model'              => 'required|string|max:100',
            'ai_ollama_url'         => 'nullable|string|max:256',
            'ai_ollama_model'       => 'nullable|string|max:100',
            'ai_rate_limit'         => 'required|integer|min:1|max:1000',
            
            // Branding
            'ai_chatbot_name'       => 'nullable|string|max:50',
            'ai_chatbot_icon'       => 'nullable|string|max:50',
            'ai_chatbot_logo'       => 'nullable|image|mimes:png,jpg,jpeg,svg,webp|max:512',
            'ai_fab_parent'         => 'nullable|in:true,false',
            'ai_fab_school'         => 'nullable|in:true,false',
            
            // AI Generation Config
            'ai_temperature'        => 'nullable|numeric|min:0|max:2',
            'ai_max_tokens'         => 'nullable|integer|min:256|max:32768',
            'ai_timeout'            => 'nullable|integer|min:10|max:120',
            'ai_context_messages'   => 'nullable|integer|min:2|max:50',
            
            // Default Token Limits
            'ai_default_limit_student' => 'nullable|integer|min:0|max:1000000',
            'ai_default_limit_parent'  => 'nullable|integer|min:0|max:1000000',
            'ai_default_limit_teacher' => 'nullable|integer|min:0|max:1000000',
            'ai_default_limit_admin'   => 'nullable|integer|min:0|max:1000000',
            
            // Intent Engine
            'ai_intent_fallback'       => 'nullable|in:true,false',
            'ai_intent_fallback_mode'  => 'nullable|in:gemini,chatgpt,ollama',
        ]);

        $settingsToSave = [
            // Core Settings
            'ai_enabled'            => $request->input('ai_enabled'),
            'ai_mode'               => $request->input('ai_mode'),
            'ai_model'              => $request->input('ai_model'),
            'ai_ollama_url'         => rtrim((string) $request->input('ai_ollama_url'), '/'),
            'ai_ollama_model'       => $request->input('ai_ollama_model'),
            'ai_rate_limit'         => (string) $request->input('ai_rate_limit'),
            
            // Branding
            'ai_chatbot_name'       => $request->input('ai_chatbot_name', 'AI Assistant'),
            'ai_chatbot_icon'       => $request->input('ai_chatbot_icon', 'fas fa-robot'),
            'ai_fab_parent'         => $request->input('ai_fab_parent', 'false'),
            'ai_fab_school'         => $request->input('ai_fab_school', 'false'),
            
            // AI Generation Config
            'ai_temperature'        => (string) $request->input('ai_temperature', '0.9'),
            'ai_max_tokens'         => (string) $request->input('ai_max_tokens', '8192'),
            'ai_timeout'            => (string) $request->input('ai_timeout', '30'),
            'ai_context_messages'   => (string) $request->input('ai_context_messages', '10'),
            
            // Default Token Limits
            'ai_default_limit_student' => (string) $request->input('ai_default_limit_student', '10000'),
            'ai_default_limit_parent'  => (string) $request->input('ai_default_limit_parent', '15000'),
            'ai_default_limit_teacher' => (string) $request->input('ai_default_limit_teacher', '25000'),
            'ai_default_limit_admin'   => (string) $request->input('ai_default_limit_admin', '50000'),
            
            // Intent Engine
            'ai_intent_fallback'       => $request->input('ai_intent_fallback', 'false'),
            'ai_intent_fallback_mode'  => $request->input('ai_intent_fallback_mode', 'gemini'),
        ];

        // Only update API key if a new one is provided
        $newKey = $request->input('ai_api_key');
        if (!empty($newKey) && !str_contains($newKey, '••••')) {
            $settingsToSave['ai_api_key'] = $newKey;
        }

        // Handle logo upload
        if ($request->hasFile('ai_chatbot_logo')) {
            // Delete old logo if exists
            $oldLogo = $this->getSetting('ai_chatbot_logo', '');
            if (!empty($oldLogo) && Storage::disk('public')->exists($oldLogo)) {
                Storage::disk('public')->delete($oldLogo);
            }

            $path = $request->file('ai_chatbot_logo')->store('ai-chatbot', 'public');
            $settingsToSave['ai_chatbot_logo'] = $path;
        }

        // Handle logo removal
        if ($request->input('remove_logo') === '1') {
            $oldLogo = $this->getSetting('ai_chatbot_logo', '');
            if (!empty($oldLogo) && Storage::disk('public')->exists($oldLogo)) {
                Storage::disk('public')->delete($oldLogo);
            }
            $settingsToSave['ai_chatbot_logo'] = '';
        }

        foreach ($settingsToSave as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        return redirect()->back()->with('success', 'AI settings updated successfully.');
    }

    private function getSetting(string $key, string $default = ''): string
    {
        return Setting::where('key', $key)->value('value') ?? $default;
    }
}
