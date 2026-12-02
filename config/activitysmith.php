<?php

return [

    /*
     * Create a key at https://activitysmith.com/app/keys. Without one, the application starts and
     * sending fails.
     */
    'api_key' => env('ACTIVITYSMITH_API_KEY'),

    /*
     * How long one request may take, in seconds.
     */
    'timeout' => env('ACTIVITYSMITH_TIMEOUT', 30),

];
