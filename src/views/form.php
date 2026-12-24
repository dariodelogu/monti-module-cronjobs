<?php
    \Document::get()->title = $cronjob->id ? __("Edit cronjob") : __("New cronjob");
    $this->parent(module_view("Admin::template"));
?>

<?php $this->start_section("admin_content") ?>
	<form action="<?=$action ?? ""?>" method="POST" id="cronjob-form">
		<?=csrf_input()?>
		<?=method_input($method ?? "POST")?>
		<div class="row">
			<div class="col-md-8">
				<div class="card mb-3">
					<div class="card-body">
						<h2 class="h6 mb-3"><?=__("What to run")?></h2>
						<div>
							<div>
								<?= view("HTMLelements/checkbox", [
									"text" => __("Script path"),
									"type" => "radio",
									"checked" => \Session::get_input("cronjob_type", $cronjob->type) == "module",
									"attributes" => [
										"value" => "module",
										"name" => "cronjob_type",
										"required"
									]
								]) ?>
							</div>
							<div>
								<label><?=__("Path")?></label>
								<?= view("HTMLelements/input-text", [
									"attributes" => [
										"name" => "cronjob_script_path",
										"value" => \Session::get_input("cronjob_script_path", $cronjob->script_path)
									] + ($cronjob->type == "module" ? ["required"] : [])
								]) ?>
								<small class="text-muted">(cronjobs/&lt;path&gt;.php)</small>
							</div>
						</div>
						<div>
							<div class="mt-3">
								<?= view("HTMLelements/checkbox", [
									"text" => __("URL"),
									"type" => "radio",
									"checked" => \Session::get_input("cronjob_type", $cronjob->type) == "url",
									"attributes" => [
										"value" => "url",
										"name" => "cronjob_type",
										"required"
									]
								]) ?>
							</div>
							<div class="row">
								<div class="col-md-4 mt-3 mt-md-0">
									<label><?=__("Method")?></label>
									<?= view("HTMLelements/select", [
										"options" => [
											[
												"text" => "GET",
												"value" => "GET"
											],
											[
												"text" => "POST",
												"value" => "POST"
											],
											[
												"text" => "PUT",
												"value" => "PUT"
											],
											[
												"text" => "PATCH",
												"value" => "PATCH"
											],
											[
												"text" => "DELETE",
												"value" => "DELETE"
											]
										],
										"value" => \Session::get_input("cronjob_url_method", $cronjob->script_url_method),
										"attributes" => [
											"name" => "cronjob_url_method"
										] + ($cronjob->type == "url" ? ["required"] : [])
									]) ?>
								</div>
								<div class="col-md-8 mt-3 mt-md-0">
									<label><?=__("URL")?></label>
									<?= view("HTMLelements/input-text", [
										"attributes" => [
											"name" => "cronjob_url",
											"value" => \Session::get_input("cronjob_url", $cronjob->script_url)
										] + ($cronjob->type == "url" ? ["required"] : [])
									]) ?>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
			<div class="col-md-4">
				<div class="card mb-3">
					<div class="card-body">
						<h2 class="h6 mb-3"><?=__("Scheduling")?></h2>
						<div>
							<?= view("HTMLelements/checkbox", [
								"text" => __("Enabled"),
								"checked" => \Session::get_input("cronjob_enabled", $cronjob->enabled) == true,
								"attributes" => [
									"value" => 1,
									"name" => "cronjob_enabled",
								]
							]) ?>
						</div>
						<div class="mt-3 mt-md-0">
							<label><?=__("Frequency")?></label>
							<?= view("HTMLelements/input-number", [
								"attributes" => [
									"name" => "cronjob_freq_count",
									"value" => \Session::get_input("cronjob_freq_count", $cronjob->frequency_count),
									"min" => 1,
									"step" => 1,
									"required"
								]
							]) ?>
						</div>
						<div class="mt-3">
							<label><?=__("Frequency type")?></label>
							<?= view("HTMLelements/select", [
								"value" => \Session::get_input("cronjob_freq_type", $cronjob->frequency_type),
								"attributes" => [
									"name" => "cronjob_freq_type",
									"required",
								],
								"options" => $frequency_types->map(function($text, $value) {
									return [
										"text" => $text,
										"value" => $value
									];
								})
							]) ?>
						</div>
					</div>
				</div>
				<div class="card mb-3">
					<div class="card-body">
						<h2 class="h6 mb-3"><?=__("Execution period")?></h2>
						<div class="mt-3">
							<label><?=__("Execution start date")?></label>
							<?= view("HTMLelements/input-date", [
								"attributes" => [
									"name" => "cronjob_exec_start",
									"value" => \Session::get_input("cronjob_exec_start", $cronjob->execution_period_start ? $cronjob->execution_period_start->format("Y-m-d H:i") : ""),
									"id" => "cronjob-start-date"
								],
								"options" => [
									"enableTime" => true
								]
							]) ?>
						</div>
						<div class="mt-3">
							<label><?=__("Execution end date")?></label>
							<?= view("HTMLelements/input-date", [
								"attributes" => [
									"name" => "cronjob_exec_end",
									"value" => \Session::get_input("cronjob_exec_end", $cronjob->execution_period_end ? $cronjob->execution_period_end->format("Y-m-d H:i") : ""),
									"id" => "cronjob-end-date"
								],
								"options" => [
									"enableTime" => true
								]
							]) ?>
						</div>
						<div><small><?=__("Imposta questo valore per eseguire il cronjob tra le date salezionate")?></small></div>
					</div>
				</div>
			</div>
		</div>
			
		<div class="text-end">
			<button type="submit" class="btn btn-primary btn-main-save-action"><?=__("Save")?></button>
		</div>
	</form>
<?php $this->stop_section(); ?>

<?php $this->start_script("js"); ?>
	<script>
		sjs.documentReady(function() {
			sjs("#cronjob-form").bind("submit", function(e) {
				var start = sjs('[name="cronjob_exec_start"]').first()._flatpickr.latestSelectedDateObj;
				var end = sjs('[name="cronjob_exec_end"]').first()._flatpickr.latestSelectedDateObj;
				var check = [start, end].filter((item) => item);
				if(check.length == 0) {
					return true;
				}
				else if(check.length == 1) {
					notify.error({title: "<?=__("One date missing")?>"});
					return false;
				}
				var valid = true;
				if(check.length == 2) {
					try {
						if(start.getTime() >= end.getTime()) {
							notify.error({title: "<?=__("Start date must be before end date")?>"});
							return false;
						}
						return true;
					}
					catch(err) {
						return false;
					}
				}
				return true;
			});

			sjs('[name="cronjob_type"]').bind("change", function(el) {
				var checked = sjs('[name="cronjob_type"]:checked').first();
				sjs('[name="cronjob_script_path"]').toggleAttr("required", "required", checked.value == "module");
				sjs('[name="cronjob_url_method"], [name="cronjob_url"]').toggleAttr("required", "required", checked.value != "module");
			});
		});
	</script>
<?php $this->stop_script(); ?>