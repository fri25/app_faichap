<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Transition refusée par les règles métier (ex. affecter un livreur à une commande annulée).
 * Le message est en français et peut être affiché tel quel à l'utilisateur.
 */
class WorkflowException extends RuntimeException {}
