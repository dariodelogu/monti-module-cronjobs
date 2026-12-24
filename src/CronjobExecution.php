<?php
	namespace App\Modules\Cronjobs;

	class CronjobExecution extends \App\System\MVC\Model {

		public $table = "cronjobs_executions",
			   $timestamps = false,
			   $casts = [
					"created_at" => "datetime"
			   ]
		;
	}