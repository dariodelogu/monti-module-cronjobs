<?php
	return [
		/**
		 * Minutes a single cronjob can run before PHP stops it
		 */
		"job_time_limit_minutes" => 5,

		/**
		 * Minutes the run of all the due cronjobs can last
		 */
		"runner_time_limit_minutes" => 10,

		/**
		 * Executions of each cronjob kept in the history. The older ones are deleted
		 */
		"executions_kept" => 50
	];
