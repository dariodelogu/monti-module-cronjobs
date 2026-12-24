<?php
	namespace App\Modules\Cronjobs;

    class Bootstrap {

        public function init() {
			new Cronjobs()->load_routes();
			\App\System\MVC\View\View::addModuleSourcePath(__DIR__ . "/views", "Cronjobs");
			\App\System\Project::pushModule("Cronjobs", Cronjobs::class);
        }
    }
