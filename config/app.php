<?php
// config/app.php

return [
    'name'           => getenv('APP_NAME') ?: 'StudyMate AI',
    'env'            => getenv('APP_ENV') ?: 'local',
    'debug'          => filter_var(getenv('APP_DEBUG') ?: true, FILTER_VALIDATE_BOOLEAN),
    'url'            => getenv('APP_URL') ?: 'http://localhost:8080',
    'secret'         => getenv('APP_SECRET') ?: 'studymate_default_secret_key_32',
    'timezone'       => 'Asia/Ho_Chi_Minh',
    'ai_service_url' => getenv('AI_SERVICE_URL') ?: 'http://127.0.0.1:8000',
    'ai_internal_key'=> getenv('AI_INTERNAL_KEY') ?: 'sm_internal_secure_token_987654321',
];
