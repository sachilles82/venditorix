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
                'claude-opus-4-6' => [
                    'label' => 'Claude Opus 4.6',
                    'default_input_price_per_1m' => 5.00,
                    'default_output_price_per_1m' => 25.00,
                ],
                'claude-sonnet-4-6' => [
                    'label' => 'Claude Sonnet 4.6',
                    'default_input_price_per_1m' => 3.00,
                    'default_output_price_per_1m' => 15.00,
                ],
                'claude-opus-4-5-20251101' => [
                    'label' => 'Claude Opus 4.5',
                    'default_input_price_per_1m' => 5.00,
                    'default_output_price_per_1m' => 25.00,
                ],
                'claude-sonnet-4-5-20250929' => [
                    'label' => 'Claude Sonnet 4.5',
                    'default_input_price_per_1m' => 3.00,
                    'default_output_price_per_1m' => 15.00,
                ],
                'claude-sonnet-4-20250514' => [
                    'label' => 'Claude Sonnet 4',
                    'default_input_price_per_1m' => 3.00,
                    'default_output_price_per_1m' => 15.00,
                ],
                'claude-3-5-sonnet-20241022' => [
                    'label' => 'Claude 3.5 Sonnet',
                    'default_input_price_per_1m' => 3.00,
                    'default_output_price_per_1m' => 15.00,
                ],
                'claude-haiku-4-5-20251001' => [
                    'label' => 'Claude Haiku 4.5',
                    'default_input_price_per_1m' => 0.80,
                    'default_output_price_per_1m' => 4.00,
                ],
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
                    'default_input_price_per_1m' => 0.28,
                    'default_output_price_per_1m' => 0.42,
                ],
                'deepseek-reasoner' => [
                    'label' => 'DeepSeek Reasoner',
                    'default_input_price_per_1m' => 0.55,
                    'default_output_price_per_1m' => 2.19,
                ],
            ],
        ],

        'gemini' => [
            'driver' => 'gemini',
            'key' => env('GEMINI_API_KEY'),
            'label' => 'Google Gemini',
            'default_model' => env('GEMINI_MODEL', 'gemini-2.0-flash'),
            'models' => [
                'gemini-2.0-flash' => [
                    'label' => 'Gemini 2.0 Flash',
                    'default_input_price_per_1m' => 0.10,
                    'default_output_price_per_1m' => 0.40,
                ],
                'gemini-2.5-pro-preview-06-05' => [
                    'label' => 'Gemini 2.5 Pro',
                    'default_input_price_per_1m' => 1.25,
                    'default_output_price_per_1m' => 10.00,
                ],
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
                    'default_input_price_per_1m' => 1.75,
                    'default_output_price_per_1m' => 14.00,
                ],
                'gpt-5.1' => [
                    'label' => 'GPT-5.1',
                    'default_input_price_per_1m' => 1.25,
                    'default_output_price_per_1m' => 10.00,
                ],
                'gpt-5' => [
                    'label' => 'GPT-5',
                    'default_input_price_per_1m' => 1.25,
                    'default_output_price_per_1m' => 10.00,
                ],
                'gpt-4.1' => [
                    'label' => 'GPT-4.1',
                    'default_input_price_per_1m' => 2.00,
                    'default_output_price_per_1m' => 8.00,
                ],
                'gpt-4o' => [
                    'label' => 'GPT-4o',
                    'default_input_price_per_1m' => 2.50,
                    'default_output_price_per_1m' => 10.00,
                ],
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
                    'default_input_price_per_1m' => 0.50,
                    'default_output_price_per_1m' => 1.50,
                ],
                'mistral-medium-3-1-25-08' => [
                    'label' => 'Mistral Medium 3.1',
                    'default_input_price_per_1m' => 0.40,
                    'default_output_price_per_1m' => 2.00,
                ],
            ],
        ],

        'qwen' => [
            'driver' => 'qwen',
            'key' => env('QWEN_API_KEY'),
            'label' => 'Qwen',
            'default_model' => env('QWEN_MODEL', 'qwen-max'),
            'models' => [
                'qwen-max' => [
                    'label' => 'Qwen Max',
                    'default_input_price_per_1m' => 1.60,
                    'default_output_price_per_1m' => 6.40,
                ],
                'qwen-plus' => [
                    'label' => 'Qwen Plus',
                    'default_input_price_per_1m' => 0.40,
                    'default_output_price_per_1m' => 1.20,
                ],
            ],
        ],

        'ollama' => [
            'driver' => 'ollama',
            'key' => env('OLLAMA_API_KEY', ''),
            'url' => env('OLLAMA_BASE_URL', 'http://localhost:11434'),
            'label' => 'Ollama',
            'default_model' => env('OLLAMA_MODEL', 'llama3'),
            'models' => [],
        ],
    ],

];
