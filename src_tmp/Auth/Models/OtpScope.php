<?php

namespace SaQle\Auth\Models;

use SaQle\Orm\Entities\Model\Schema\{
	 Model, 
	 Table
};

class OtpScope extends Model {

	 protected function table_schema(Table $table) : void {

	 	 $table->name('otp_scopes');

	 	 $table->primary_key('scope_id');

		 $table->fields([ 
		     'scope_hash' => Table::char_field()->required()->unique()->max_length(100),
		     'recipient' => Table::char_field()->required()->max_length(255),
		     'purpose' => Table::char_field()->required()->max_length(100)
		 ]);

		 $table->action_on_duplicate('RETURN_EXISTING');

		 $table->with_user_audit(false); 
		 $table->with_timestamps(false);
		 $table->with_soft_delete(false);
	 }
}
