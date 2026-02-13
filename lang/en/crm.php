<?php

return [

    /*
    |--------------------------------------------------------------------------
    | CRM Integration Language Lines
    |--------------------------------------------------------------------------
    */

    'labels' => [
        'account_name' => 'Account Name',
        'account_website' => 'Website',
        'account_phone' => 'Phone',
        'deal_name' => 'Deal Name',
        'deal_stage' => 'Deal Stage',
        'submit' => 'Create Deal',
    ],

    'placeholders' => [
        'account_name' => 'Enter account name',
        'account_website' => 'https://example.com',
        'account_phone' => '+1 (555) 123-4567',
        'deal_name' => 'Enter deal name',
        'deal_stage' => 'Select a stage',
    ],

    'messages' => [
        'success' => 'Deal and Account were created successfully in Zoho CRM.',
        'error' => 'Failed to create records in Zoho CRM. Please try again.',
        'no_token' => 'CRM integration is not configured. Please complete the OAuth setup first.',
        'token_refresh_failed' => 'Failed to refresh CRM access token.',
        'form_title' => 'Create Deal with Account',
        'account_section' => 'Account Information',
        'deal_section' => 'Deal Information',
    ],

    'errors' => [
        'api_error' => 'Zoho API returned an error: :message',
        'connection_failed' => 'Could not connect to Zoho CRM API.',
        'invalid_grant' => 'The OAuth grant code is invalid or expired.',
    ],

    'deal_stages' => [
        'Qualification' => 'Qualification',
        'Needs Analysis' => 'Needs Analysis',
        'Value Proposition' => 'Value Proposition',
        'Identify Decision Makers' => 'Identify Decision Makers',
        'Proposal/Price Quote' => 'Proposal/Price Quote',
        'Negotiation/Review' => 'Negotiation/Review',
        'Closed Won' => 'Closed Won',
        'Closed Lost' => 'Closed Lost',
        'Closed-Lost to Competition' => 'Closed-Lost to Competition',
    ],

];
