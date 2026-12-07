<?php

namespace SaQle\Middleware\Interfaces;

use SaQle\Http\Message\Message;

interface OutboundMiddlewareInterface extends MiddlewareInterface {
     public function outbound(Pipeable $incoming, ?Pipeable $outgoing = null, array ...$args): Message;
}