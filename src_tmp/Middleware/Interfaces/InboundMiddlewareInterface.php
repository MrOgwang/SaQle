<?php

namespace SaQle\Middleware\Interfaces;

use SaQle\Http\Message\Message;

interface InboundMiddlewareInterface extends MiddlewareInterface {
     public function inbound(Pipeable $pipeable, array ...$args): Message;
}