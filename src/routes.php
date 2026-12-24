<?php
	router()->get("/cronjobs/check", "\App\Modules\Cronjobs\Cronjobs@check")->name("cronjobs.check")->withoutLanguage();
	router()->group("admin", function($g) {
		router()->group("cronjobs", function($g) {
			$g->get("/", "Cronjobs@index")->name("cronjobs.admin.index");

			$g->get("/new", "Cronjobs@new")->name("cronjobs.admin.new");
			$g->post("/", "Cronjobs@store")->name("cronjobs.admin.store");

			$g->get("/{id}", "Cronjobs@edit")->name("cronjobs.admin.edit");
			$g->patch("/{id}", "Cronjobs@update")->name("cronjobs.admin.update");

			$g->delete("/{id}", "Cronjobs@delete")->name("cronjobs.admin.delete");

			$g->patch("/{id}/start-stop", "Cronjobs@start_stop")->name("cronjobs.admin.start_stop");
		})->middleware(\App\Modules\RolesAndPermissions\Middlewares\Can::class, "cronjobs.manage");
	})
	->middleware(\App\Modules\Users\Middlewares\IsLogged::class)
	->middleware(\App\Modules\Admin\Middlewares\AdminMiddleware::class)
	->namespace("\App\Modules\Cronjobs");