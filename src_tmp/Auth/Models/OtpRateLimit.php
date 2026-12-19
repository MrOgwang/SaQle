<?php

namespace SaQle\Auth\Models;

use SaQle\Orm\Entities\Model\Schema\{
	 Model, 
	 Table
};

class OtpRateLimit extends Model {

	 protected function table_schema(Table $table) : void {

	 	 $table->name('otp_rate_limits');

	 	 $table->primary_key('id');

		 $table->fields([
		 	 'identifier' => Table::char_field()->required()->unique()->max_length(64),
		 	 'attempts' => Table::integer_field()->size('small')->required()->default(0)->min(0),
		 	 'window_started_at' => Table::integer_field()->size('big')->required()->min(0)
		 ]);

		 $table->with_timestamps(false);
		 $table->with_soft_delete(false);
		 $table->with_user_audit(false);

		 $table->action_on_duplicate('RETURN_EXISTING');
	 }
}
