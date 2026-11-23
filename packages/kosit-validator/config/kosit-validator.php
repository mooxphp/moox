<?php

use Moox\KositValidator\Models\KositValidatable;

/*
|--------------------------------------------------------------------------
| Moox Configuration
|--------------------------------------------------------------------------
|
| This configuration file uses translatable strings. If you want to
| translate the strings, you can do so in the language files
| published from moox_core. Example:
|
| 'trans//core::core.all',
| loads from common.php
| outputs 'All'
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Navigation Group
    |--------------------------------------------------------------------------
    |
    | The translatable title of the navigation group in the
    | Filament Admin Panel. Instead of a translatable
    | string, you may also use a simple string.
    |
    */

    'navigation_group' => 'KoSIT Validator',

    /*
    |--------------------------------------------------------------------------
    | Base Path
    |--------------------------------------------------------------------------
    |
    | Root directory for KoSIT validator artifacts (JAR and XRechnung config).
    |
    */
    'base_path' => env('KOSIT_BASE_PATH', storage_path('app/private/kosit')),

    /*
    |--------------------------------------------------------------------------
    | Release checksums (validator & XRechnung)
    |--------------------------------------------------------------------------
    |
    | When bumping version or download_url for either artifact below, download the new
    | release asset and run:
    |   curl -fsSL <download_url> | shasum -a 256
    | then update the matching sha256 env key. Install aborts on mismatch; runtime
    | validation aborts before Java when the on-disk JAR digest does not match.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Validator
    |--------------------------------------------------------------------------
    |
    | KoSIT standalone validator JAR version and download URL.
    |
    */
    'validator' => [
        'version' => env('KOSIT_VALIDATOR_VERSION', '1.6.3'),
        'download_url' => env(
            'KOSIT_VALIDATOR_URL',
            'https://github.com/itplr-kosit/validator/releases/download/v1.6.3/validator-1.6.3-standalone.jar'
        ),
        'sha256' => env(
            'KOSIT_VALIDATOR_SHA256',
            '799e64befca97d4080e03608c80b85dd5a5ecc5f4ae4f35d1116ec2855b9a7c9'
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | XRechnung
    |--------------------------------------------------------------------------
    |
    | XRechnung validator configuration bundle version, release date, and URL.
    |
    */
    'xrechnung' => [
        'version' => env('KOSIT_XRECHNUNG_VERSION', '3.0.2'),
        'release_date' => env('KOSIT_XRECHNUNG_RELEASE_DATE', '2026-08-31'),
        'download_url' => env(
            'KOSIT_XRECHNUNG_URL',
            'https://github.com/itplr-kosit/validator-configuration-xrechnung/releases/download/v2026-08-31/xrechnung-3.0.2-validator-configuration-2026-08-31.zip'
        ),
        'sha256' => env(
            'KOSIT_XRECHNUNG_SHA256',
            '2530cd107c414511c5d0462ec10f886910395abfca820db82e83d70bf01221a8'
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Paths
    |--------------------------------------------------------------------------
    |
    | Relative subdirectory names under the base path for validator and config.
    |
    */
    'paths' => [
        'validator_dir' => 'validator',
        'xrechnung_dir' => 'xrechnung',
    ],

    /*
    |--------------------------------------------------------------------------
    | Installer safety
    |--------------------------------------------------------------------------
    |
    | Guards kosit:install against misconfigured base paths and download URLs.
    | Escape hatches are for local/testing only — never enable in production.
    |
    */
    'installer' => [
        'storage_root' => storage_path('app/private'),
        'allow_untrusted_base_path' => env('KOSIT_ALLOW_UNTRUSTED_BASE_PATH', false),
        'allow_untrusted_download_hosts' => env('KOSIT_ALLOW_UNTRUSTED_DOWNLOAD_HOSTS', false),
        'allowed_download_hosts' => [
            'github.com',
        ],
        'allowed_download_path_prefixes' => [
            '/itplr-kosit/validator/',
            '/itplr-kosit/validator-configuration-xrechnung/',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Java Binary
    |--------------------------------------------------------------------------
    |
    | Executable used to run the KoSIT validator JAR.
    |
    */
    'java_binary' => env('KOSIT_JAVA_BINARY', 'java'),

    /*
    |--------------------------------------------------------------------------
    | Validation report output
    |--------------------------------------------------------------------------
    |
    | Filesystem disk and directory where KoSIT writes `{inputBasename}-report.xml`
    | and `{inputBasename}-report.html` (validator `-o` flag), plus the directory
    | for the immutable input snapshots (`{inputs_directory}/{sha256}/{filename}`).
    | Validation rows store the disk and disk-relative paths only, so reports
    | survive release directories changing on deploy. The disk must be local.
    |
    */
    'output' => [
        'disk' => env('KOSIT_OUTPUT_DISK', 'local'),
        'directory' => env('KOSIT_OUTPUT_DIRECTORY', 'kosit-reports'),
        'inputs_directory' => env('KOSIT_INPUTS_DIRECTORY', 'kosit-inputs'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Resources
    |--------------------------------------------------------------------------
    |
    | Filament resource settings keyed by entity slug.
    |
    */
    'resources' => [
        'kosit-validation' => [
            /*
            |--------------------------------------------------------------------------
            | Title
            |--------------------------------------------------------------------------
            |
            | The translatable title of the Resource in singular and plural.
            |
            */
            'single' => 'trans//kosit-validator::kosit-validator.kosit-validation',
            'plural' => 'trans//kosit-validator::kosit-validator.kosit-validations',

            /*
            |--------------------------------------------------------------------------
            | <Tabs></Tabs>
            |--------------------------------------------------------------------------
            |
            | Define the tabs for the Resource table. They are optional, but
            | pretty awesome to filter the table by certain values.
            | You may simply do a 'tabs' => [], to disable them.
            |
            */
            'tabs' => [
                'all' => [
                    'label' => 'trans//core::core.all',
                    'icon' => 'gmdi-filter-list',
                    'query' => [],
                ],
                'passed' => [
                    'label' => 'trans//kosit-validator::fields.passed',
                    'icon' => 'gmdi-check-circle',
                    'query' => [
                        [
                            'field' => 'passed',
                            'operator' => '=',
                            'value' => true,
                        ],
                    ],
                ],
                'failed' => [
                    'label' => 'trans//core::core.failed',
                    'icon' => 'gmdi-cancel',
                    'query' => [
                        [
                            'field' => 'passed',
                            'operator' => '=',
                            'value' => false,
                        ],
                    ],
                ],
                'with-warnings' => [
                    'label' => 'trans//kosit-validator::fields.with_warnings',
                    'icon' => 'gmdi-warning',
                    'query' => [
                        [
                            'field' => '__has_message_type',
                            'operator' => '=',
                            'value' => 'warning',
                        ],
                    ],
                ],
                'with-infos' => [
                    'label' => 'trans//kosit-validator::fields.with_infos',
                    'icon' => 'gmdi-info',
                    'query' => [
                        [
                            'field' => '__has_message_type',
                            'operator' => '=',
                            'value' => 'info',
                        ],
                    ],
                ],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Relations (registry)
    |--------------------------------------------------------------------------
    |
    | Declarative list of notable Eloquent relations for this entity.
    | Register owner_types when EbillingDocument (or other owners) are wired.
    |
    */
    'relations' => [
        'kosit_validatables' => [
            'kind' => 'pivot_has_many',
            'perspective' => 'related',
            'presentation' => 'tab',
            'label' => 'trans//kosit-validator::fields.validatables',
            'translation_prefix' => 'kosit-validator::fields',
            'relationship' => 'kositValidatables',
            'pivot_model' => KositValidatable::class,
            'pivot_table' => 'kosit_validatables',
            'morph_name' => 'validatable',
            'pivot_columns' => [],
            'actions' => [
                'header' => [],
                'record' => ['view'],
            ],
            'owner_types' => [
                // Owner packages (e.g. e-billing) register types at boot.
            ],
        ],
    ],

];
