<?php

namespace SaQle\Modules\Platform\Components\ManageTenant;

use SaQle\Http\Message\Message;
use SaQle\Core\Support\Session;
 
class Controller {

	 public function get(string $slug) : Message {

	 	 $tenant_model = config('tenancy.tenant.model');

	 	 $tenant = $tenant_model::using(system_connection())->get()->where('slug__eq', $slug)->limit(1)->first_or_null();

	 	 if(!$tenant){
	 	 	 throw bad_request_exception("Invalid tenant identification!");
	 	 } 

	 	 $multitenant = config('tenancy.enabled');

	 	 if($multitenant){

	 	 	 request()->user->tenant_id = $tenant->tenant_id;

	 	     Session::set('__manage_tenant__', true);
	 	 }

		 return Message::redirect(
		 	 route(
		 	 	 resource_route_name(
		 	 	 	action: 'overview', 
		 	 	 	is_platform: false
		 	 	 )
		 	 ) 
		 );
	 }

}