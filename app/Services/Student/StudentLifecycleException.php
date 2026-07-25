<?php

namespace App\Services\Student;

use RuntimeException;

/**
 * Thrown when a student lifecycle transition is illegal (e.g. graduating a
 * student who has already left, transferring a passed-out student, leaving
 * someone twice). Caught at the controller boundary and shown as a friendly
 * message — never a 500.
 */
class StudentLifecycleException extends RuntimeException
{
}
