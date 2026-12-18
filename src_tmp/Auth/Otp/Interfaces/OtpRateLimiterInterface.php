<?php

namespace SaQle\Auth\Otp\interfaces;

interface OtpRateLimiterInterface {
     public function consume(string $key, int $limit, int $window) : bool;
}