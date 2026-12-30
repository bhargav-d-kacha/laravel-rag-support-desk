<?php

return [

    // Each customer message handled by AI uses one credit.
    'monthly_ai_credits' => (int) env('MONTHLY_AI_CREDITS', 200),

    // Hours until a ticket must be answered.
    'answer_within' => [
        'urgent' => 1,
        'high' => 4,
        'normal' => 24,
        'low' => 72,
    ],

    'close_answered_after_days' => 7,
    'keep_idempotency_keys_days' => 7,

    // Work that has been in progress for longer than this is treated as lost.
    'stuck_after_minutes' => 15,

];
