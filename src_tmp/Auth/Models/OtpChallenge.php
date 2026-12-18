<?php

namespace SaQle\Auth\Models;

use SaQle\Orm\Entities\Model\Schema\{
	 Model, 
	 Table
};

class OtpChallenge extends Model {

	 protected function table_schema(Table $table) : void {

	 	 $table->name('otp_challenges');

	 	 $table->primary_key('challenge_id');

		 $table->fields([
		 	 'id' => Table::char_field()->required()->unique()->max_length(255),
		     'recipient' => Table::char_field()->required()->max_length(255),
		     'purpose' => Table::char_field()->required()->max_length(100),
		     'delivery' => Table::char_field()->required()->max_length(255),
		     'code_hash' => Table::char_field()->required()->max_length(64),
		     'attempts' => Table::integer_field()->size('small')->required()->default(0)->min(0),
		     'max_attempts' => Table::integer_field()->size('small')->required()->default(5)->min(0),
		     'resends' => Table::integer_field()->size('small')->required()->default(0)->min(0),
		     'params' => Table::text_field(),
		     'expires_at' => Table::datetime_field()->required(),
		     'resend_after' => Table::datetime_field()->required(),
		     'consumed_at' => Table::datetime_field(),
		     'invalidated_at' => Table::datetime_field(),
		 ]);

		 $table->with_timestamps(true);
		 $table->with_soft_delete(true);
	 }
}
