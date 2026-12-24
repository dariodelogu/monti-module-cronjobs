<?php
    $this->parent(module_view("Admin::template"));
    \Document::get()->title = __("Cronjobs list");
?>

<?php $this->start_style(); ?>
    <style>
        .status-btn {
            font-size: 0.7rem;
        }

        .status-btn.bg-success {
            padding: 4px 6px;
        }

        .status-btn.bg-warning {
            padding: 4px 7px;
        }
    </style>
<?php $this->stop_style(); ?>

<?php $this->start_section("admin_content") ?>
	<div class="text-end">
        <a href="<?=url("cronjobs.admin.new")?>" class="btn btn-primary"><?=__("New cronjob")?></a>
    </div>
    <div class="mt-3">
		<?= view("HTMLelements/table", [
            "advanced" => true,
			"var_name" => "cronjobsDT",
			"columns" => [__("URL"), __("Esecuzione"), __("Stato"), ""],
			"rows" => $list->map(function($item) {
                if(!$item->enabled) {
                    $icon = "play";
                    $color = "success";
                    $title = __("Avvia");
                }
                else {
                    $icon = "stop";
                    $color = "warning";
                    $title = __("Ferma");
                }

    			return [
					$item->type == "module" ? $item->script_path : $item->script_url,
                    $item->execution_string,
					$title . ' <a href="' . url("cronjobs.admin.start_stop", ["id" => $item->id]) . '" class="status-btn text-white text-center rounded-circle bg-' . $color . '" title="' . $title . '" data-model="' . $item->id . '"><i class="bi bi-' . $icon . '"></i></a>',
                    '<a href="' . url("cronjobs.admin.edit", ["id" => $item->id]) . '" class="btn btn-sm text-primary">' . __("Edit") . '</a>
                    <a href="#" class="btn btn-sm text-danger btn-delete" data-model="' . $item->id . '">' . __("Delete") . '</a>
                    '
				];
			})
		]) ?>
	</div>
<?php $this->stop_section(); ?>

<?php $this->start_script(); ?>
	<script>
		sjs.documentReady(function() {
			cronjobsDT.onRender = function() {
                sjs(".btn-delete").bind("click", function(e) {
                    e.preventDefault();
                    var model = sjs(this).first().getAttribute("data-model");
                    var row = sjs(this).first().closest("tr");
                    modal.confirm({
                        text: "<?=__("Are you sure?")?>",
                        confirm: function() {
                            sjs.ajax({
                                url: "<?=url("cronjobs.admin.delete", ["id" => "__REPLACE__"])?>".replace("__REPLACE__", model),
                                type: "delete",
                                success: function(r) {
                                    if(r.trim() == 1) {
                                        notify.success();
                                        cronjobsDT.table.rows.remove(row);
                                        cronjobsDT.render();
                                    }
                                    else {
                                        notify.error();
                                    }
                                },
                                error: function() {
                                    notify.error();
                                }
                            });
                        }
                    });
                });

                sjs(".status-btn").bind("click", function(e) {
                    e.preventDefault();
                    var model = sjs(this).first().getAttribute("data-model");
                    modal.confirm({
                        text: "<?=__("Vuoi confermare?")?>",
                        confirm: function() {
                            sjs.ajax({
                                url: "<?=url("cronjobs.admin.start_stop", ["id" => "__REPLACE__"])?>".replace("__REPLACE__", model),
                                type: "patch",
                                success: function(r) {
                                    if(r.trim() == 1) {
                                        notify.success();
                                        location.reload();
                                    }
                                    else {
                                        notify.error();
                                    }
                                },
                                error: function() {
                                    notify.error();
                                }
                            });
                        }
                    });
                });
            };
            cronjobsDT.render();
		});
	</script>
<?php $this->stop_script(); ?>