<?php
	namespace App\Modules\Cronjobs;

	use App\System\Http\ServerRequest;
	use Illuminate\Database\Schema\Blueprint;

	class Cronjobs extends \App\System\MVC\Controller {

		/**
		 * @return     array  List of arrays with "name" and "name_display"
		 */
		public function permissions(): array {
			return [
				[
					"name" => "cronjobs.manage",
					"name_display" => "Cronjobs manage"
				]
			];
		}

		public function setup(array $options = []) {
			$this->copyResources("Cronjobs", [
				"only" => [
					"config"
				]
			]);
		}

		public function setupDatabase(array $options = []) {
			$schema = \App\System\Database::schema();

			if(!$schema->hasTable("cronjobs")) {
				$schema->create("cronjobs", function(Blueprint $table) {
					$table->integer("id", true);
					$table->string("script_path")->default("");
					$table->enum("script_url_method", [
						"GET",
						"POST",
						"PUT",
						"PATCH",
						"DELETE"
					])->default("GET");
					$table->text("script_url")->nullable();
					$table->integer("frequency_count")->default(0);
					$table->enum("frequency_type", [
						"unset",
						"minute",
						"hour",
						"day",
						"week",
						"month",
						"year"
					])->default("unset");
					$table->dateTime("execution_period_start")->nullable();
					$table->dateTime("execution_period_end")->nullable();
					$table->string("execution_time", 5)->nullable();
					$table->boolean("enabled")->default(false);
					$table->enum("type", [
						"module",
						"url"
					]);
					$table->boolean("running")->default(false);
					$table->dateTime("created_at")->useCurrent();
					$table->dateTime("updated_at")->useCurrent()->useCurrentOnUpdate();
					$table->dateTime("deleted_at")->nullable();
					$table->integer("creation_user");
					$table->integer("deletion_user")->nullable();
				});
			}

			if(!$schema->hasTable("cronjobs_executions")) {
				$schema->create("cronjobs_executions", function(Blueprint $table) {
					$table->integer("id", true);
					$table->integer("cronjob_id")->default(0);
					$table->mediumText("response")->nullable();
					$table->dateTime("created_at")->useCurrent();
				});
			}
		}

		public function boot_admin() {
			\App\Modules\Admin\MenuComposer\MenuComposer::push([
				"title" => __("Cronjobs"),
				"link" => url("cronjobs.admin.index"),
				"icon" => "bi bi-clock",
				"can" => "cronjobs.manage"
			], "cronjobs");
		}

		/**
		 * Scheduler entry point: runs the due cronjobs. Always ends with status 500, to mislead unwanted visitors.
		 * With CRONJOBS_TOKEN in .env the caller must send it as "token", otherwise nothing runs.
		 * @return     never
		 */
		public function check() {
			$required_token = (string)env_var("CRONJOBS_TOKEN", "");
			if($required_token !== "") {
				if(!hash_equals($required_token, (string)ServerRequest::get()->input("token", ""))) {
					http_response_code(500);
					exit();
				}
			}
			set_time_limit((int)config("cronjobs.runner_time_limit_minutes", 10) * 60);
			$now = new \DateTime();
			foreach(Cronjob::/* on("default")-> */where("enabled", 1)->where("running", 0)->get() as $cronjob) {
				//a cronjob with wrong data must not stop the following ones
				try {
					$period_start = $cronjob->execution_period_start;
					$period_end = $cronjob->execution_period_end;
					if(!is_null($period_start) && !is_null($period_end)) {
						if(($period_start->getTimestamp() > $period_end->getTimestamp())
						|| ($now->getTimestamp() < $period_start->getTimestamp())
						|| ($now->getTimestamp() > $period_end->getTimestamp())) {
							/* http_response_code(500);
							exit(); */
							continue;
						}
					}
					$period = null;
					if($cronjob->frequency_type == "minute") {
						$period = "T%sM";
					}
					else if($cronjob->frequency_type == "hour") {
						$period = "T%sH";
					}
					else if($cronjob->frequency_type == "day") {
						$period = "%sD";
					}
					/*else if($cronjob->frequency_type == "week") {
						$period = "%sW";
					}*/
					else if($cronjob->frequency_type == "month") {
						$period = "%sM";
					}
					else if($cronjob->frequency_type == "year") {
						$period = "%sY";
					}
					//without a frequency a cronjob never runs
					if($period === null || $cronjob->frequency_count < 1) {
						continue;
					}

					$last_execution = $cronjob->last_execution();
					if($last_execution == null) {
						$cronjob->execute();
					}
					else {
						//to the minute: the scheduler doesn't call at the same second every time
						$next_execution_time = $last_execution->created_at->copy()->startOfMinute();
						$next_execution_time->add(new \DateInterval("P" . str_replace("%s", $cronjob->frequency_count, $period)));
						if($now->getTimestamp() >= $next_execution_time->getTimestamp()) {
							$cronjob->execute();
						}
					}
				}
				catch(\Throwable) {}
			}
			http_response_code(500);
			exit();
		}

		/**
		 * @return     mixed  Module view "Cronjobs::index"
		 */
		public function index() {
			return module_view("Cronjobs::index", [
				"list" => Cronjob::all()
			]);
		}

		/**
		 * @return     mixed  Module view "Cronjobs::form"
		 */
		public function new() {
			return module_view("Cronjobs::form", [
				"cronjob" => new Cronjob(),
				"action" => url("cronjobs.admin.store"),
				"frequency_types" => collect(Cronjob::getSchedulableFrequencyTypes())
			]);
		}

		/**
		 * @param      ServerRequest  $request  Submitted request
		 * @return     \App\System\Validator\Validator
		 */
		private function validateCronjob($request) {
			$v = validator($request->all(), [
				"cronjob_enabled" => ["nullable", "boolean"],
				"cronjob_type" => ["required", "string", "in:module,url"],
				"cronjob_script_path" => ["nullable", "string", "required_if:cronjob_type,module", "regex:/^(?!.*\.\.)[A-Za-z0-9_\/-]+$/"],
				"cronjob_url_method" => ["nullable", "string", "in:GET,POST,PUT,PATCH,DELETE", "required_if:cronjob_type,url"],
				"cronjob_url" => ["nullable", "string", "required_if:cronjob_type,url"],
				"cronjob_freq_count" => ["required", "integer", "regex:/^[1-9][0-9]*$/"],
				"cronjob_freq_type" => ["required", "string", "in:" . implode(",", array_keys(Cronjob::getSchedulableFrequencyTypes()))],
				"cronjob_exec_start" => ["nullable", "date:Y-m-d H:i", "before:cronjob_exec_end"],
				"cronjob_exec_end" => ["nullable", "date:Y-m-d H:i", "after:cronjob_exec_start"],
			]);
			return $v;
		}

		/**
		 * @param      ServerRequest  $request  Submitted request
		 * @param      Cronjob  $cronjob  Cronjob to fill
		 * @return     Cronjob
		 */
		private function setCronjobData($request, $cronjob) {
			$cronjob->enabled = $request->filled("cronjob_enabled");
			$cronjob->type = $request->input("cronjob_type");
			$cronjob->script_path = $request->input("cronjob_script_path", "");
			$cronjob->script_url_method = $request->input("cronjob_url_method") ?: "GET";
			$cronjob->script_url = $request->input("cronjob_url") ?: null;
			$cronjob->frequency_count = $request->input("cronjob_freq_count");
			$cronjob->frequency_type = $request->input("cronjob_freq_type");
			$cronjob->execution_period_start = $request->input("cronjob_exec_start") ?: null;
			$cronjob->execution_period_end = $request->input("cronjob_exec_end") ?: null;
			return $cronjob;
		}

		/**
		 * @param      ServerRequest  $request  Submitted request
		 * @return     \App\System\Http\RedirectResponse  To the list, or back to the form if the validation fails
		 */
		public function store(ServerRequest $request) {
			$v = $this->validateCronjob($request);
			if(!$v->fails()) {
				$cronjob = $this->setCronjobData($request, new Cronjob());
				$cronjob->creation_user = \Auth::id();
				$cronjob->save();
			}
			else {
				return redirect(url("cronjobs.admin.new"), [
					"with_inputs" => true
				]);
			}

			return redirect(url("cronjobs.admin.index"));
		}

		/**
		 * @param      int|string  $id  Cronjob id
		 * @return     mixed  Module view "Cronjobs::form"
		 */
		public function edit($id) {
			$cronjob = Cronjob::findOr404($id);
			return module_view("Cronjobs::form", [
				"cronjob" => $cronjob,
				"action" => url("cronjobs.admin.update", ["id" => $cronjob->id]),
				"method" => "PATCH",
				"frequency_types" => collect(Cronjob::getSchedulableFrequencyTypes())
			]);
		}

		/**
		 * @param      ServerRequest  $request  Submitted request
		 * @param      int|string  $id  Cronjob id
		 * @return     \App\System\Http\RedirectResponse  To the list, or back to the form if the validation fails
		 */
		public function update(ServerRequest $request, $id) {
			$cronjob = Cronjob::findOr404($id);
			$v = $this->validateCronjob($request);
			if(!$v->fails()) {
				$cronjob = $this->setCronjobData($request, $cronjob);
				$cronjob->save();
			}
			else {
				return redirect(url("cronjobs.admin.edit", ["id" => $cronjob->id]), [
					"with_inputs" => true
				]);
			}

			return redirect(url("cronjobs.admin.index"));
		}

		/**
		 * @param      int|string  $id  Cronjob id
		 * @return     bool
		 */
		public function start_stop($id) {
			$cronjob = Cronjob::findOr404($id);
			$cronjob->enabled = !$cronjob->enabled;
			return $cronjob->save();
		}

		/**
		 * Soft delete if it has executions, permanent delete otherwise.
		 * @param      int|string  $id  Cronjob id
		 * @return     bool|null
		 */
		public function delete($id) {
			$cronjob = Cronjob::findOr404($id);
			if($cronjob->executions->count()) {
				return (bool)$cronjob->delete();
			}
			return $cronjob->forceDelete();
		}
	}