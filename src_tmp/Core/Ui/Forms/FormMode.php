<?php
declare(strict_types=1);

namespace SaQle\Core\Ui\Forms;

enum FormMode : string {
     case CREATE = "create";
     case UPDATE = "update";
     case VIEW   = "view";
     case FILTER = "filter";
     case SEARCH = "search";

     public static function from_string(string $mode, ?self $default = null): ?self {
         return self::tryFrom(strtolower(trim($mode))) ?? $default;
     }
}