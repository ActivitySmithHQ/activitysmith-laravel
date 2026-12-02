<?php

namespace ActivitySmith\Laravel;

use RuntimeException;

class MissingApiKey extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('ActivitySmith needs an API key. Set ACTIVITYSMITH_API_KEY in your .env file.');
    }
}
