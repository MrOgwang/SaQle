<?php

namespace SaQle\Auth\Identity\Tenant\Providers;

use SaQle\Auth\Identity\Tenant\Interfaces\{
     TenantProviderInterface,
     TenantInterface
};

class DefaultTenantProvider implements TenantProviderInterface {

     private string $model_class;

     public function __construct(){
         $this->model_class = config('tenancy.tenant.model');
     }

     public function find(string|int $id): ?TenantInterface {
         return $this->model_class::using(system_connection())->get()
         ->where('tenant_id', $id)
         ->or_where('tenant_name', $id)
         ->or_where('slug', $id)
         ->first_or_null();
     }
}