<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Cross-Chain Swap Execution Providers
    |--------------------------------------------------------------------------
    */
    'swap' => [
        'default_provider' => env('SWAP_DEFAULT_PROVIDER', 'near_intents'),
        'quote_ttl_minutes' => (int) env('NEAR_INTENTS_QUOTE_TTL_MINUTES', 15),
        // Rough USD limits per swap, used for clear "amount too small / too large" messages.
        'min_amount_usd' => (float) env('SWAP_MIN_AMOUNT_USD', 1),
        'max_amount_usd' => (float) env('SWAP_MAX_AMOUNT_USD', 250000),
        // How long a provider that returned 5xx / timed out is skipped.
        'provider_down_seconds' => (int) env('SWAP_PROVIDER_DOWN_SECONDS', 180),
    ],

    'near_intents' => [
        'base_url' => rtrim((string) env('NEAR_INTENTS_BASE_URL', 'https://1click.chaindefuser.com'), '/'),
        'api_key' => env('NEAR_INTENTS_API_KEY', env('NEAR_INTENTS_JWT')),
        'partner_fee_bps' => (int) env('NEAR_INTENTS_PARTNER_FEE_BPS', 0),
        'partner_fee_recipient' => env('NEAR_INTENTS_PARTNER_FEE_RECIPIENT'),
        'timeout_seconds' => (int) env('NEAR_INTENTS_TIMEOUT_SECONDS', 20),
        'referral' => env('NEAR_INTENTS_REFERRAL', 'zihubridge'),
    ],

    // Relay (relay.link) deposit-address swaps. Turned on only when RELAY_API_KEY is set.
    // Free key: https://dashboard.relay.link -> Apps -> Create an App.
    'relay' => [
        'base_url' => rtrim((string) env('RELAY_BASE_URL', 'https://api.relay.link'), '/'),
        'api_key' => env('RELAY_API_KEY'),
        'timeout_seconds' => (int) env('RELAY_TIMEOUT_SECONDS', 20),
        'referrer' => env('RELAY_REFERRER', 'zihubridge.com'),
        // Platform fee on Relay swaps is paid to this EVM address (claimed later as USDC). Empty = no fee.
        'fee_recipient' => env('RELAY_FEE_RECIPIENT'),
        'fee_bps' => (int) env('RELAY_FEE_BPS', 0),
    ],

];
