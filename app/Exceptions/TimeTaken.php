<?php

namespace App\Exceptions;

use Exception;

/**
 * Someone else has an appointment at this time, perhaps since a second ago.
 */
class TimeTaken extends Exception {}
