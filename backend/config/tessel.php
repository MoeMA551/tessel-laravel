<?php

return [
    // Yearly vacation allowance given to anyone without a balance for that year yet
    'leave_default_days' => (int) env('TESSEL_LEAVE_DEFAULT_DAYS', 25),
];
