<?php

return [
    'credentials_file' => env('RECOVERY_CREDENTIALS_FILE', '/run/janus-secrets/recovery-admin.json'),
    'helper_socket' => env('RECOVERY_HELPER_SOCKET', '/run/janus-recovery/helper.sock'),
    'session_minutes' => (int) env('RECOVERY_SESSION_MINUTES', 15),
];
