<?php

namespace SaQle\Auth\Otp;

use SaQle\Auth\Otp\Interfaces\OtpRateLimiterInterface;

class OtpRateLimiter implements OtpRateLimiterInterface {
	 public function consume(string $key, int $limit, int $window): bool {
	 	  return true;
	 }
}