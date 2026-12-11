#!/usr/bin/env php
<?php

declare(strict_types=1);

use Doctrine\ORM\Tools\Console\ConsoleRunner;
use Doctrine\ORM\Tools\Console\EntityManagerProvider\SingleManagerProvider;

$container = require dirname(__DIR__) . '/config/bootstrap.php';

ConsoleRunner::run(
    new SingleManagerProvider($container['em'])
);
