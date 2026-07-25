<?php

namespace Database\Seeders;

use App\Models\KnowledgeBase\AiModel;
use Illuminate\Database\Seeder;

class AiModelsSeeder extends Seeder
{
    /**
     * Seed the ai_models table with default models.
     * 
     * Pricing as of Feb 2026 (update as needed):
     * - Gemini 1.5 Flash: $0.075 input, $0.30 output per 1M tokens
     * - Gemini 1.5 Pro: $1.25 input, $5.00 output per 1M tokens
     * - GPT-4o Mini: $0.15 input, $0.60 output per 1M tokens
     * - GPT-4o: $2.50 input, $10.00 output per 1M tokens
     */
    public function run(): void
    {
        $models = [
            // =====================================================================
            // GEMINI MODELS
            // =====================================================================
            [
                'provider'           => 'gemini',
                'model_id'           => 'gemini-1.5-flash',
                'display_name'       => 'Gemini Flash',
                'description'        => 'Fast and cost-effective for everyday tasks',
                'input_price_per_1m' => 0.0750,
                'output_price_per_1m'=> 0.3000,
                'context_window'     => 1000000,
                'max_output_tokens'  => 8192,
                'is_enabled'         => true,
                'sort_order'         => 1,
            ],
            [
                'provider'           => 'gemini',
                'model_id'           => 'gemini-1.5-pro',
                'display_name'       => 'Gemini Pro',
                'description'        => 'Most capable Gemini model for complex tasks',
                'input_price_per_1m' => 1.2500,
                'output_price_per_1m'=> 5.0000,
                'context_window'     => 2000000,
                'max_output_tokens'  => 8192,
                'is_enabled'         => false,
                'sort_order'         => 2,
            ],
            [
                'provider'           => 'gemini',
                'model_id'           => 'gemini-2.0-flash',
                'display_name'       => 'Gemini 2.0 Flash',
                'description'        => 'Next-gen fast model with improved reasoning',
                'input_price_per_1m' => 0.1000,
                'output_price_per_1m'=> 0.4000,
                'context_window'     => 1000000,
                'max_output_tokens'  => 8192,
                'is_enabled'         => false,
                'sort_order'         => 3,
            ],

            // =====================================================================
            // OPENAI MODELS
            // =====================================================================
            [
                'provider'           => 'openai',
                'model_id'           => 'gpt-4o-mini',
                'display_name'       => 'GPT-4o Mini',
                'description'        => 'Affordable and intelligent small model',
                'input_price_per_1m' => 0.1500,
                'output_price_per_1m'=> 0.6000,
                'context_window'     => 128000,
                'max_output_tokens'  => 16384,
                'is_enabled'         => false,
                'sort_order'         => 10,
            ],
            [
                'provider'           => 'openai',
                'model_id'           => 'gpt-4o',
                'display_name'       => 'GPT-4o',
                'description'        => 'Most capable OpenAI model',
                'input_price_per_1m' => 2.5000,
                'output_price_per_1m'=> 10.0000,
                'context_window'     => 128000,
                'max_output_tokens'  => 16384,
                'is_enabled'         => false,
                'sort_order'         => 11,
            ],
        ];

        foreach ($models as $model) {
            AiModel::updateOrCreate(
                ['provider' => $model['provider'], 'model_id' => $model['model_id']],
                $model
            );
        }
    }
}
