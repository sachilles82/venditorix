<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default AI Provider Names
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the AI providers below should be the
    | default for AI operations when no explicit provider is provided
    | for the operation. This should be any provider defined below.
    |
    */

    'default' => env('AI_PROVIDER', 'deepseek'),
    'default_model' => env('AI_MODEL'),
    'default_for_images' => 'gemini',
    'default_for_audio' => 'openai',
    'default_for_transcription' => 'openai',
    'default_for_embeddings' => 'openai',
    'default_for_reranking' => 'cohere',

    /*
    |--------------------------------------------------------------------------
    | Caching
    |--------------------------------------------------------------------------
    |
    | Below you may configure caching strategies for AI related operations
    | such as embedding generation. You are free to adjust these values
    | based on your application's available caching stores and needs.
    |
    */

    'caching' => [
        'embeddings' => [
            'cache' => false,
            'store' => env('CACHE_STORE', 'database'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | AI Providers
    |--------------------------------------------------------------------------
    |
    | Below are each of your AI providers defined for this application. Each
    | represents an AI provider and API key combination which can be used
    | to perform tasks like text, image, and audio creation via agents.
    |
    */

    'providers' => [
        'anthropic' => [
            'driver' => 'anthropic',
            'key' => env('ANTHROPIC_API_KEY'),
            'label' => 'Anthropic',
            'default_model' => env('ANTHROPIC_MODEL', 'claude-sonnet-4-6'),
            'models' => [
                //                'claude-opus-4-6' => [
                //                    'label' => 'Claude Opus 4.6',
                //                    'openrouter_id' => 'anthropic/claude-opus-4.6',
                //                    'context_window' => '200K',
                //                    'max_output' => '128K',
                //                    'json_support' => 'Ja (Tool)',
                //                    'batch_discount' => '50%',
                //                    'cache_discount' => '90%',
                //                    'status' => 'current',
                //                    'suitability' => 'high',
                //                    'source_url' => 'https://platform.claude.com',
                //                ],
                'claude-sonnet-4-6' => [
                    'label' => 'Claude Sonnet 4.6',
                    'openrouter_id' => 'anthropic/claude-sonnet-4.6',
                    'context_window' => '200K',
                    'max_output' => '64K',
                    'json_support' => 'Ja (Tool)',
                    'batch_discount' => '50%',
                    'cache_discount' => '90%',
                    'status' => 'current',
                    'suitability' => 'high',
                    'source_url' => 'https://platform.claude.com',
                ],
                //                'claude-opus-4-5-20251101' => [
                //                    'label' => 'Claude Opus 4.5',
                //                    'openrouter_id' => 'anthropic/claude-opus-4.5',
                //                    'context_window' => '200K',
                //                    'max_output' => '128K',
                //                    'json_support' => 'Ja (Tool)',
                //                    'batch_discount' => '50%',
                //                    'cache_discount' => '90%',
                //                    'status' => 'current',
                //                    'suitability' => 'high',
                //                    'source_url' => 'https://platform.claude.com',
                //                ],
                'claude-sonnet-4-5-20250929' => [
                    'label' => 'Claude Sonnet 4.5',
                    'openrouter_id' => 'anthropic/claude-sonnet-4.5',
                    'context_window' => '200K',
                    'max_output' => '64K',
                    'json_support' => 'Ja (Tool)',
                    'batch_discount' => '50%',
                    'cache_discount' => '90%',
                    'status' => 'current',
                    'suitability' => 'high',
                    'source_url' => 'https://platform.claude.com',
                ],
                //                'claude-sonnet-4-20250514' => [
                //                    'label' => 'Claude Sonnet 4',
                //                    'openrouter_id' => 'anthropic/claude-sonnet-4',
                //                    'context_window' => '200K',
                //                    'max_output' => '64K',
                //                    'json_support' => 'Ja (Tool)',
                //                    'batch_discount' => '50%',
                //                    'cache_discount' => '90%',
                //                    'status' => 'legacy',
                //                    'suitability' => 'high',
                //                    'source_url' => 'https://platform.claude.com',
                //                ],
                //                'claude-3-5-sonnet-20241022' => [
                //                    'label' => 'Claude 3.5 Sonnet',
                //                    'openrouter_id' => 'anthropic/claude-3.5-sonnet',
                //                    'context_window' => '200K',
                //                    'max_output' => '64K',
                //                    'json_support' => 'Ja (Tool)',
                //                    'batch_discount' => '50%',
                //                    'cache_discount' => '90%',
                //                    'status' => 'legacy',
                //                    'suitability' => 'high',
                //                    'source_url' => 'https://platform.claude.com',
                //                ],
                //                'claude-haiku-4-5-20251001' => [
                //                    'label' => 'Claude Haiku 4.5',
                //                    'openrouter_id' => 'anthropic/claude-haiku-4.5',
                //                    'context_window' => '200K',
                //                    'max_output' => '128K',
                //                    'json_support' => 'Ja (Tool)',
                //                    'batch_discount' => '50%',
                //                    'cache_discount' => '90%',
                //                    'status' => 'current',
                //                    'suitability' => 'high',
                //                    'source_url' => 'https://platform.claude.com',
                //                ],
            ],
        ],

        'deepseek' => [
            'driver' => 'deepseek',
            'key' => env('DEEPSEEK_API_KEY'),
            'label' => 'DeepSeek',
            'default_model' => env('DEEPSEEK_MODEL', 'deepseek-chat'),
            'models' => [
                'deepseek-chat' => [
                    'label' => 'DeepSeek Chat',
                    'openrouter_id' => 'deepseek/deepseek-chat',
                    'context_window' => '128K',
                    'max_output' => '8K',
                    'json_support' => 'Begrenzt',
                    'batch_discount' => "\u{2014}",
                    'cache_discount' => '90%',
                    'status' => 'current',
                    'suitability' => 'high',
                    'source_url' => 'https://api-docs.deepseek.com',
                ],
                //                'deepseek-reasoner' => [
                //                    'label' => 'DeepSeek Reasoner',
                //                    'openrouter_id' => 'deepseek/deepseek-r1',
                //                    'context_window' => '128K',
                //                    'max_output' => '8K',
                //                    'json_support' => 'Begrenzt',
                //                    'batch_discount' => "\u{2014}",
                //                    'cache_discount' => '50%',
                //                    'status' => 'current',
                //                    'suitability' => 'high',
                //                    'source_url' => 'https://api-docs.deepseek.com',
                //                ],
            ],
        ],

        'gemini' => [
            'driver' => 'gemini',
            'key' => env('GEMINI_API_KEY'),
            'label' => 'Google Gemini',
            'default_model' => env('GEMINI_MODEL', 'gemini-2.0-flash'),
            'models' => [
                //                'gemini-2.0-flash' => [
                //                    'label' => 'Gemini 2.0 Flash',
                //                    'openrouter_id' => 'google/gemini-2.0-flash-001',
                //                    'context_window' => '1M',
                //                    'max_output' => '8K',
                //                    'json_support' => 'Ja (Schema)',
                //                    'batch_discount' => '50%',
                //                    'cache_discount' => '75%',
                //                    'status' => 'current',
                //                    'suitability' => 'high',
                //                    'source_url' => 'https://ai.google.dev/gemini-api/docs/pricing',
                //                ],
                'gemini-2.5-pro' => [
                    'label' => 'Gemini 2.5 Pro',
                    'openrouter_id' => 'google/gemini-2.5-pro',
                    'context_window' => '1M',
                    'max_output' => '65K',
                    'json_support' => 'Ja (Schema)',
                    'batch_discount' => '50%',
                    'cache_discount' => '90%',
                    'status' => 'current',
                    'suitability' => 'high',
                    'source_url' => 'https://ai.google.dev/gemini-api/docs/pricing',
                ],
                //                'gemini-2.5-pro-preview-06-05' => [
                //                    'label' => 'Gemini 2.5 Pro (Preview)',
                //                    'openrouter_id' => 'google/gemini-2.5-pro-preview',
                //                    'context_window' => '1M',
                //                    'max_output' => '65K',
                //                    'json_support' => 'Ja (Schema)',
                //                    'batch_discount' => '50%',
                //                    'cache_discount' => '90%',
                //                    'status' => 'preview',
                //                    'suitability' => 'high',
                //                    'source_url' => 'https://ai.google.dev/gemini-api/docs/pricing',
                //                ],
            ],
        ],

        'openai' => [
            'driver' => 'openai',
            'key' => env('OPENAI_API_KEY'),
            'label' => 'OpenAI',
            'default_model' => env('OPENAI_MODEL', 'gpt-4.1'),
            'models' => [
                'gpt-5.2' => [
                    'label' => 'GPT-5.2',
                    'openrouter_id' => 'openai/gpt-5.2',
                    'context_window' => '400K',
                    'max_output' => '128K',
                    'json_support' => 'Ja (nativ)',
                    'batch_discount' => '50%',
                    'cache_discount' => '90%',
                    'status' => 'current',
                    'suitability' => 'high',
                    'source_url' => 'https://openai.com/api/pricing',
                ],
                'gpt-5.1' => [
                    'label' => 'GPT-5.1',
                    'openrouter_id' => 'openai/gpt-5.1',
                    'context_window' => '400K',
                    'max_output' => '128K',
                    'json_support' => 'Ja (nativ)',
                    'batch_discount' => '50%',
                    'cache_discount' => '90%',
                    'status' => 'current',
                    'suitability' => 'high',
                    'source_url' => 'https://openai.com/api/pricing',
                ],
                //                'gpt-5' => [
                //                    'label' => 'GPT-5',
                //                    'openrouter_id' => 'openai/gpt-5',
                //                    'context_window' => '400K',
                //                    'max_output' => '128K',
                //                    'json_support' => 'Ja (nativ)',
                //                    'batch_discount' => '50%',
                //                    'cache_discount' => '90%',
                //                    'status' => 'current',
                //                    'suitability' => 'high',
                //                    'source_url' => 'https://openai.com/api/pricing',
                //                ],
                //                'gpt-4.1' => [
                //                    'label' => 'GPT-4.1',
                //                    'openrouter_id' => 'openai/gpt-4.1',
                //                    'context_window' => '1M',
                //                    'max_output' => '128K',
                //                    'json_support' => 'Ja (nativ)',
                //                    'batch_discount' => '50%',
                //                    'cache_discount' => '75%',
                //                    'status' => 'current',
                //                    'suitability' => 'high',
                //                    'source_url' => 'https://openai.com/api/pricing',
                //                ],
                //                'gpt-4o' => [
                //                    'label' => 'GPT-4o',
                //                    'openrouter_id' => 'openai/gpt-4o',
                //                    'context_window' => '128K',
                //                    'max_output' => '128K',
                //                    'json_support' => 'Ja (nativ)',
                //                    'batch_discount' => '50%',
                //                    'cache_discount' => '50%',
                //                    'status' => 'legacy',
                //                    'suitability' => 'high',
                //                    'source_url' => 'https://openai.com/api/pricing',
                //                ],
            ],
        ],

        'mistral' => [
            'driver' => 'mistral',
            'key' => env('MISTRAL_API_KEY'),
            'label' => 'Mistral',
            'default_model' => env('MISTRAL_MODEL', 'mistral-large-latest'),
            'models' => [
                'mistral-large-latest' => [
                    'label' => 'Mistral Large 3',
                    'openrouter_id' => 'mistralai/mistral-large-2512',
                    'context_window' => '256K',
                    'max_output' => '128K',
                    'json_support' => 'Ja (Schema)',
                    'batch_discount' => '50%',
                    'cache_discount' => "\u{2014}",
                    'status' => 'current',
                    'suitability' => 'high',
                    'source_url' => 'https://mistral.ai/pricing',
                ],
                //                'mistral-medium-3-1-25-08' => [
                //                    'label' => 'Mistral Medium 3.1',
                //                    'openrouter_id' => 'mistralai/mistral-medium-latest',
                //                    'context_window' => '128K',
                //                    'max_output' => '128K',
                //                    'json_support' => 'Ja (Schema)',
                //                    'batch_discount' => '50%',
                //                    'cache_discount' => "\u{2014}",
                //                    'status' => 'current',
                //                    'suitability' => 'high',
                //                    'source_url' => 'https://mistral.ai/pricing',
                //                ],
            ],
        ],
    ],

];
