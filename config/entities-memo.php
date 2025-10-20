<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Table Name
    |--------------------------------------------------------------------------
    |
    | The table name for storing entity memos.
    |
    */
    'table_name' => env('ENTITIES_MEMO_TABLE', 'entity_memos'),

    /*
    |--------------------------------------------------------------------------
    | Supported Types
    |--------------------------------------------------------------------------
    |
    | The types of values that can be stored in memos.
    |
    */
    'supported_types' => [
        'string',
        'integer',
        'float',
        'boolean',
        'json',
        'array',
        'date',
        'datetime',
        'text',
    ],

    /*
    |--------------------------------------------------------------------------
    | Searchable Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for searchable value generation.
    |
    */
    'searchable' => [
        'enabled' => true,
        'max_length' => 255,
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Configuration
    |--------------------------------------------------------------------------
    |
    | Configure caching for memo values (optional feature).
    |
    */
    'cache' => [
        'enabled' => env('ENTITIES_MEMO_CACHE', false),
        'ttl' => 3600, // 1 hour
        'prefix' => 'memo',
    ],

    /*
    |--------------------------------------------------------------------------
    | Performance Settings
    |--------------------------------------------------------------------------
    |
    | Performance-related configuration options.
    |
    */
    'eager_load' => env('ENTITIES_MEMO_EAGER_LOAD', false),
    'chunk_size' => 100,

    /*
    |--------------------------------------------------------------------------
    | Access Control
    |--------------------------------------------------------------------------
    |
    | Enable/disable permissions system for memos.
    |
    */
    'enable_permissions' => env('ENTITIES_MEMO_PERMISSIONS', false),

    /*
    |--------------------------------------------------------------------------
    | Soft Deletes
    |--------------------------------------------------------------------------
    |
    | Enable soft deletes for memos.
    |
    */
    'soft_deletes' => env('ENTITIES_MEMO_SOFT_DELETES', true),
];
