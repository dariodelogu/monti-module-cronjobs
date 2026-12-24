<?php
	namespace App\Modules\Cronjobs;

	class Cronjob extends \App\System\MVC\Model {
		use \Illuminate\Database\Eloquent\SoftDeletes;

		public $casts = [
			"execution_period_start" => "datetime",
			"execution_period_end" => "datetime"
		];

		/**
		 * Frequency units as unit => translated label.
		 * @return     array  Unit => label
		 */
		public static function getFrequencyTypes() {
			return [
				"unset" => __("Non impostato"),
				"minute" => __("Minuti"),
				"hour" => __("Ore"),
				"day" => __("Giorni"),
				//"week" => __("Settimana"),
				"month" => __("Mesi"),
				"year" => __("Anni")
			];
		}

		/**
		 * The frequencies a cronjob can be saved with: "unset" is only the value of the ones never scheduled.
		 *
		 * @return     array  Type => label
		 */
		public static function getSchedulableFrequencyTypes(): array {
			return array_diff_key(self::getFrequencyTypes(), [
				"unset" => true
			]);
		}

		/**
		 * Human readable schedule.
		 * @return     string
		 */
		public function getExecutionStringAttribute() {
			return __("Ogni :count :type :period", [
				"count" => $this->frequency_count,
				"type" => mb_strtolower(self::getFrequencyTypes()[$this->frequency_type]),
				"period" => !is_null($this->execution_period_start) && !is_null($this->execution_period_end) ? " " . __("tra :start_date e :end_date", [
					"start_date" => $this->execution_period_start->format("d/m/Y H:i"),
					"end_date" => $this->execution_period_end->format("d/m/Y H:i"),
				]) : ''
			]);
		}

		/**
		 * @return     \Illuminate\Database\Eloquent\Relations\HasMany
		 */
		public function executions() {
			return $this->hasMany(CronjobExecution::class);
		}

		/**
		 * @return     CronjobExecution|null
		 */
		public function last_execution() {
			return $this->executions()->orderBy("created_at", "desc")->first();
		}

		/**
		 * Calls "script_url" with "script_url_method", without a body.
		 * @return     array  "result" (bool) and "response" (string)
		 */
		private function execute_url() {
			$result = [
				"result" => false,
				"response" => ""
			];

			$request_method = $this->script_url_method ?: "GET";

			$ch = curl_init();
			curl_setopt($ch, CURLOPT_URL, $this->script_url);
			curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $request_method);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			//set_time_limit() doesn't count the time spent waiting for the network
			curl_setopt($ch, CURLOPT_TIMEOUT, (int)config("cronjobs.job_time_limit_minutes", 5) * 60);
			//an empty body sends "Content-Length: 0", some servers require it
			if(in_array($request_method, ["POST", "PUT", "PATCH"])) {
				curl_setopt($ch, CURLOPT_POSTFIELDS, "");
			}
			$response = curl_exec($ch);
			if($response === false) {
				return $result;
			}

			$result["result"] = true;
			$result["response"] = $response;
			return $result;
		}

		/**
		 * Includes "script_path" from the project "cronjobs" folder.
		 * @return     mixed  Value returned by the script, or an array with "result" false if the script is not valid
		 */
		private function execute_script() {
			$result = [
				"result" => false,
				"response" => ""
			];
			//path relative to the project "cronjobs" folder, without extension
			if($this->script_path == "" || str_contains($this->script_path, "..")) {
				return $result;
			}
			$script_file = root_path("cronjobs/" . ltrim($this->script_path, "/") . ".php");
			if(file_exists($script_file)) {
				return include $script_file;
			}
			return $result;
		}

		/**
		 * Makes a response fit the "response" column: JSON if it is not a string, cut at the size of a MEDIUMTEXT.
		 * @param      mixed  $response  Response of the script or of the URL
		 * @return     string
		 */
		private function prepare_response($response) {
			if(!is_string($response)) {
				$response = (string)json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
			}
			//bytes that are not UTF-8 would be refused by the database
			$response = mb_scrub($response, "UTF-8");
			return mb_strcut($response, 0, 16777215, "UTF-8");
		}

		/**
		 * Skips a running cronjob, keeps the last 50 successful executions. Always returns false.
		 * @return     bool  Always false
		 */
		public function execute() {
			if($this->running) {
				return false;
			}
			$exec = [
				"result" => false,
				"response" => "[]"
			];
			//the interval starts from here, not from the end of a long task
			$started_at = date("Y-m-d H:i:s");
			$this->running = 1;
			$this->save();

			set_time_limit((int)config("cronjobs.job_time_limit_minutes", 5) * 60);

			$released = false;
			register_shutdown_function(function() use (&$released) {
				if(!$released) {
					$this->running = 0;
					$this->save();
				}
			});

			try {
				if($this->type == "module") {
					$exec = $this->execute_script();
				}
				else {
					$exec = $this->execute_url();
				}
			}
			catch(\Throwable) {}
			$released = true;
			$this->running = 0;
			$this->save();
			if($exec["result"] ?? false) {
				$ce = new CronjobExecution();
				$ce->setConnection($this->getConnectionName());
				$ce->cronjob_id = $this->id;
				$ce->response = $this->prepare_response($exec["response"] ?? "");
				$ce->created_at = $started_at;
				$save = $ce->save();
				if($save) {
					//keeps only the last executions
					$executions_kept = (int)config("cronjobs.executions_kept", 50);
					$lastest = CronjobExecution::where("cronjob_id", $this->id)->orderBy("created_at", "desc")->take($executions_kept);
					CronjobExecution::where("cronjob_id", $this->id)->whereNotIn("id", $lastest->get()->pluck("id")->toArray())->delete();
				}
			}
			return false;
		}
	}