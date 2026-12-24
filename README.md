# Monti Cronjobs module

`dariodelogu/monti-module-cronjobs` provides the cronjobs of a project, managed from the admin area. A request to `/cronjobs/check` runs the ones that are due.

It is a module of the [Monti framework](https://www.montiphpframework.com).

## Requirements

The module needs a Monti project and

* the Admin module
* the Users module
* the Roles and permissions module
* the PHP extension `curl`

Composer installs the other modules too.

## Installation

```bash
composer require dariodelogu/monti-module-cronjobs
php monti setup
```

The setup prepares the module in the project, with its tables and its resources.

## Documentation

The documentation of the module is on the website of the [Monti framework](https://www.montiphpframework.com).

## License

Distributed under the Apache License, Version 2.0, same as the rest of the Monti framework.
