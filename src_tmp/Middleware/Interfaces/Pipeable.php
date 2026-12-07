<?php

namespace SaQle\Middleware\Interfaces;

/**
 * Pipeable
 * 
 * Marks an object that can be taken through a middleware
 * pipeline
 * */
interface Pipeable {
	 public function middleware() : array;
}