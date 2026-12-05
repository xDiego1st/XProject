<?php

return [
    'api' => [
        'unauthenticated' => 'Unauthenticated. Authentication token is invalid or missing.',
        'forbidden' => 'Access denied.',
        'throttled' => 'Too many requests. Please try again in a moment.',
        'not_found' => 'API endpoint not found.',
        'not_found_url' => 'The path :path is not registered on this system.',
        'method_not_allowed' => 'HTTP method is not allowed for this endpoint.',
        'method_not_allowed_detail' => 'Method :method is not allowed for :path.',
        'invalid_input' => 'Invalid input.',
        'validation_failed' => 'Validation failed',
        'service_unavailable' => 'Service is currently under maintenance. Please try again shortly.',
        'bad_request' => 'Bad request.',
        'conflict' => 'Data state conflict occurred.',
        'unprocessable' => 'API request could not be processed.',
        'internal_error' => 'An internal server error occurred.',
    ],

    'recovery' => [
        'home' => 'Go to Home',
        'dashboard' => 'Open Dashboard',
        'sign_in' => 'Sign In',
        'back' => 'Go Back',
        'reload' => 'Reload Page',
        'retry_after' => 'Try Again',
        'copy_ref' => 'Copy Reference ID',
    ],

    'catalog' => [
        400 => [
            'category' => 'Invalid Request',
            'description' => 'The server could not understand or process the request due to malformed parameters or link structure.',
            'reassurance' => 'No worries — your account data is safe. Double-check the URL or repeat the action from the previous page.',
        ],
        401 => [
            'category' => 'Authentication Required',
            'description' => 'This page or resource requires identity verification before it can be accessed.',
            'reassurance' => 'Please sign in with your account credentials to continue securely.',
        ],
        402 => [
            'category' => 'Activation Required',
            'description' => 'The requested feature or service capacity requires an active plan or module activation.',
            'reassurance' => 'Contact your system administrator to verify your license or module quota.',
        ],
        403 => [
            'category' => 'Restricted Access',
            'description' => 'Your account does not have authorization to open this page or perform this action.',
            'reassurance' => 'IAM security policies protect sensitive data. Access rights can only be determined and assigned by a SUPER-ADMIN.',
        ],
        404 => [
            'category' => 'Page Not Found',
            'description' => 'The page or record you are looking for may have been moved, deleted, or mistyped.',
            'reassurance' => 'Nothing is broken with your account. Use the buttons below to return to an active page.',
        ],
        405 => [
            'category' => 'Method Not Supported',
            'description' => 'The HTTP request method used is not permitted for this route.',
            'reassurance' => 'Return to the previous page and use the standard action controls in the interface.',
        ],
        408 => [
            'category' => 'Request Timeout',
            'description' => 'The browser connection took too long before the server received the complete request.',
            'reassurance' => 'Check your network stability and reload the page.',
        ],
        419 => [
            'category' => 'Form Session Expired',
            'description' => 'The security token for this page has expired after staying open too long.',
            'reassurance' => 'Reload this page to refresh your security token.',
        ],
        422 => [
            'category' => 'Validation Failed',
            'description' => 'Some submitted fields did not satisfy the required validation rules.',
            'reassurance' => 'Go back to the form and review the highlighted fields before resubmitting.',
        ],
        429 => [
            'category' => 'Rate Limit Reached',
            'description' => 'The system detected too many requests in a short period to protect service stability.',
            'reassurance' => 'Wait briefly until the cooldown finishes, then continue normally.',
        ],
        500 => [
            'category' => 'Internal Server Error',
            'description' => 'An unexpected issue occurred while processing your request. This incident has been logged.',
            'reassurance' => 'Your data remains safe. Try reloading shortly or share the Reference ID with technical support.',
        ],
        501 => [
            'category' => 'Feature Not Available',
            'description' => 'The requested capability or endpoint is not enabled in the current server configuration.',
            'reassurance' => 'Return to the main dashboard to use available operational modules.',
        ],
        502 => [
            'category' => 'Upstream Gateway Error',
            'description' => 'An intermediary server received an invalid response from an upstream service.',
            'reassurance' => 'This issue is typically temporary. Wait a few seconds and reload the page.',
        ],
        503 => [
            'category' => 'Service Maintenance',
            'description' => 'The system is undergoing scheduled maintenance or performance upgrades.',
            'reassurance' => 'All data is safely stored. Please check back shortly once maintenance completes.',
        ],
        504 => [
            'category' => 'Gateway Timeout',
            'description' => 'An upstream service did not respond within the gateway timeout window.',
            'reassurance' => 'Reload the page shortly or check the system queue monitor.',
        ],
    ],
];
