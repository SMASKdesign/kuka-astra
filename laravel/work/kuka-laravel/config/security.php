<?php

return [
    /* HSTS の有効期間（秒）。0 にすると出さない。常時SSL（.htaccess）と合わせて 1 年。 */
    'hsts_max_age' => (int) env('SECURITY_HSTS_MAX_AGE', 31536000),

    /* false の間は CSP を Report-Only で出す（違反してもブロックしない）。確認が済んだら true にする。 */
    'csp_enforce' => filter_var(env('SECURITY_CSP_ENFORCE', false), FILTER_VALIDATE_BOOL),
];
