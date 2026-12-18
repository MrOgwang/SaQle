<?php
namespace SaQle\Core\Notifications\Interfaces;

interface Notifier {

	 public function build() : void;

	 public function send() : bool;
}