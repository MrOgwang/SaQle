<?php

namespace SaQle\Build\Middleware;

use SaQle\Middleware\Interfaces\{
	 InboundMiddlewareInterface,
	 Pipeable
};
use SaQle\Auth\Context\ActorContext;
use SaQle\Http\Message\Message;

final class SuperUserContextMiddleware implements InboundMiddlewareInterface {
	 public function inbound(Pipeable $context, ...$args) : Message {
	 	
	 	 ActorContext::to_platform();

	 	 return Message::ok();
	 }
}
