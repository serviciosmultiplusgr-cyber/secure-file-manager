<?php

return [
    'daily_files' => max(1, min(90, (int) env('SFM_LOG_DAYS', 14))),
];
