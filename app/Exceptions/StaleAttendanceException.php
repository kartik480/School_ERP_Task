<?php

namespace App\Exceptions;

use RuntimeException;

/** The attendance entry no longer holds the status the teacher saw when requesting the correction. */
class StaleAttendanceException extends RuntimeException {}
