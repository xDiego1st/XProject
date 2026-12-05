<?php

namespace Tests\Feature;

use Tests\TestCase;

class BladeTouchUtimeErrorHandlingTest extends TestCase
{
    public function test_touch_utime_warning_is_suppressed_gracefully(): void
    {
        $handled = false;
        try {
            trigger_error('touch(): Utime failed: Operation not permitted', E_USER_WARNING);
            $handled = true;
        } catch (\ErrorException $e) {
            $handled = false;
        }

        $this->assertTrue($handled, 'The touch() warning should be intercepted and suppressed.');
    }
}
