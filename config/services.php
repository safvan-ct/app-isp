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

    'ses'      => [
        'key'    => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend'   => [
        'key' => env('RESEND_KEY'),
    ],

    'slack'    => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel'              => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // CA bundle used by ApiService when APP_ENV=local
    'http'     => [
        'local_ca_bundle' => env('HTTP_LOCAL_CA_BUNDLE', 'C:/wamp64/bin/php/php8.2.18/extras/ssl/cacert.pem'),
    ],

    // {api_key} and {book_slug} are filled in by the import services
    'hadith'   => [
        'books'   => env('HADITH_API_URL', 'https://hadithapi.com/api') . '/books?apiKey={api_key}',
        'chapter' => env('HADITH_API_URL', 'https://hadithapi.com/api') . '/{book_slug}/chapters?apiKey={api_key}',
        'hadith'  => env('HADITH_API_URL', 'https://hadithapi.com/api') . '/hadiths/?apiKey={api_key}',
        'api_key' => env('HADITH_API_KEY'),
    ],

    'sunnah'   => [
        'url'     => env('SUNNAH_API_URL', 'https://api.sunnah.com/v1'),
        'api_key' => env('SUNNAH_API_KEY'),
    ],

    // No key needed. One edition (translator) per language; the codes are listed at {url}/edition
    'quran'    => [
        'url'      => env('QURAN_API_URL', 'https://api.alquran.cloud/v1'),
        'editions' => [
            'ar' => env('QURAN_EDITION_AR', 'quran-uthmani'),
            'en' => env('QURAN_EDITION_EN', 'en.asad'),
            'ml' => env('QURAN_EDITION_ML', 'ml.abdulhameed'),
            'hi' => env('QURAN_EDITION_HI', 'hi.hindi'),
        ],
    ],
];
