<?php

namespace App\Services;

use RuntimeException;

/**
 * A Webex call failed. The message is safe to show to users; the code is the
 * HTTP status Webex returned (0 when Webex could not be reached).
 */
class WebexException extends RuntimeException
{
}
