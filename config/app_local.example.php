<?php

use function Cake\Core\env;

/*
 * Local configuration file to provide any overrides to your app.php configuration.
 * Copy and save this file as app_local.php and make changes as required.
 * Note: It is not recommended to commit files with credentials such as app_local.php
 * into source code version control.
 */
return [
    /*
     * Debug Level:
     *
     * Production Mode:
     * false: No error messages, errors, or warnings shown.
     *
     * Development Mode:
     * true: Errors and warnings shown.
     */
    'debug' => filter_var(env('DEBUG', false), FILTER_VALIDATE_BOOLEAN),

    /*
     * Security and encryption configuration
     *
     * - salt - A random string used in security hashing methods.
     *   The salt value is also used as the encryption key.
     *   You should treat it as extremely sensitive data.
     */
    'Security' => [
        'salt' => env('SECURITY_SALT', 'CHANGEME_RANDOM_SALT'),
    ],

    /*
     * Base URL for absolute links. Required when debug is false (see config/bootstrap.php).
     * For `bin/cake server` the default port is 8765.
     */
    'App' => [
        'fullBaseUrl' => env('APP_FULL_BASE_URL', 'http://100.121.74.28'),
    ],

    /*
     * Google reCAPTCHA v2 (login, register, contact). Use your own keys in production.
     */
    'Recaptcha' => [
        'siteKey'   => 'CHANGEME_RECAPTCHA_SITEKEY',
        'secretKey' => 'CHANGEME_RECAPTCHA_SECRET',
    ],

    /*
     * Connection information used by the ORM to connect
     * to your application's datastores.
     *
     * See app.php for more configuration options.
     */
    'Datasources' => [
        'default' => [
            'host' => 'localhost',
            /*
             * CakePHP will use the default DB port based on the driver selected
             * MySQL on MAMP uses port 8889, MAMP users will want to uncomment
             * the following line and set the port accordingly
             */
            //'port' => 'non_standard_port_number',

            'username' => 'fsix',
            'password' => 'CHANGEME_DB_PASSWORD',

            'database' => 'fantasticsix',
            /*
             * If not using the default 'public' schema with the PostgreSQL driver
             * set it here.
             */
            //'schema' => 'myapp',

            /*
             * You can use a DSN string to set the entire configuration
             */
            'url' => env('DATABASE_URL', null),
        ],

        /*
         * The test connection is used during the test suite.
         */
        'test' => [
            'host' => 'localhost',
            //'port' => 'non_standard_port_number',
            'username' => 'my_app',
            'password' => 'secret',
            'database' => 'test_myapp',
            //'schema' => 'myapp',
            'url' => env('DATABASE_TEST_URL', 'sqlite://127.0.0.1/tmp/tests.sqlite'),
        ],
    ],

    /*
     * Email configuration.
     *
     * Host and credential configuration in case you are using SmtpTransport
     *
     * See app.php for more configuration options.
     */
    'EmailTransport' => [
        'default' => [
            // emailit.com SMTP. Same creds as FluentSMTP on the WP host.
            // Credentials live in this gitignored file; never commit.
            'className' => Cake\Mailer\Transport\SmtpTransport::class,
            'host' => 'smtp.emailit.com',
            'port' => 587,
            'timeout' => 10,
            'username' => 'CHANGEME_SMTP_USERNAME',
            'password' => 'CHANGEME_SMTP_PASSWORD',
            'tls' => true,
            'client' => null,
            'url' => env('EMAIL_TRANSPORT_DEFAULT_URL', null),
        ],
    ],

    /*
     * Default From identity for all outbound Cake mail (password resets,
     * weekly digests, contact replies). Must match a verified sender on
     * the SMTP provider.
     */
    'Email' => [
        'default' => [
            'transport' => 'default',
            'from'      => ['admin@hearandsee.com.au' => 'Hear and See'],
            'charset'        => 'utf-8',
            'headerCharset'  => 'utf-8',
        ],
    ],

    /*
     * Contact form messages are emailed to this address (see ContactController).
     * If empty, submissions are only written to logs/logs/contact.log.
     */
    'Contact' => [
        'adminEmail' => env('CONTACT_ADMIN_EMAIL', ''),
    ],

    /*
     * TMDB (The Movie Database) configuration. Used as a fallback poster
     * source when a chain scraper does not produce a usable poster_url.
     *
     * `bearerToken` is the v4 API Read Access Token (recommended). If only
     * a v3 API key is available, set `apiKey` instead and TmdbPosterService
     * will fall back to it.
     *
     * Get a free key at https://www.themoviedb.org/settings/api
     */
    'Tmdb' => [
        'bearerToken' => env('TMDB_BEARER_TOKEN', ''),
        'apiKey' => env('TMDB_API_KEY', ''),
        'imageBase' => 'https://image.tmdb.org/t/p/w500',
    ],
];
