<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * The ticket is no longer in a state that allows the requested change.
 */
class TicketConflict extends ConflictHttpException {}
