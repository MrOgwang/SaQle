<?php

namespace SaQle\Core\Components\Config;

enum TemplatePosition: string {
     case BEFORE  = 'before';
     case AFTER   = 'after';
     case SLOT    = 'slot';
     case MAIN    = 'main';
}