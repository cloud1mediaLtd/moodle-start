<?php

// Local development configuration. This file is mounted read-only by Docker.
// It must never be used as a production configuration.

unset($CFG);
global $CFG;
$CFG = new stdClass();

$CFG->dbtype = getenv('MOODLE_DOCKER_DBTYPE');
$CFG->dblibrary = 'native';
$CFG->dbhost = 'db';
$CFG->dbname = getenv('MOODLE_DOCKER_DBNAME');
$CFG->dbuser = getenv('MOODLE_DOCKER_DBUSER');
$CFG->dbpass = getenv('MOODLE_DOCKER_DBPASS');
$CFG->prefix = 'm_';
$CFG->dboptions = [
    'dbcollation' => getenv('MOODLE_DOCKER_DBCOLLATION'),
];

$host = getenv('MOODLE_DOCKER_WEB_HOST') ?: 'localhost';
$port = getenv('MOODLE_DOCKER_WEB_PORT') ?: '8000';
$portparts = explode(':', $port);
$port = end($portparts);
$CFG->wwwroot = "http://{$host}:{$port}";

$CFG->dataroot = '/var/www/moodledata';
$CFG->admin = 'admin';
$CFG->directorypermissions = 0777;
$CFG->smtphosts = 'mailpit:1025';
$CFG->noreplyaddress = 'noreply@example.com';

// Fast local feedback. These settings deliberately trade performance for clarity.
$CFG->debug = E_ALL;
$CFG->debugdisplay = 1;
$CFG->debugstringids = 0;
$CFG->cachejs = false;
$CFG->themedesignermode = true;
$CFG->langstringcache = false;
$CFG->passwordpolicy = 0;
$CFG->cronclionly = 0;
$CFG->pathtophp = '/usr/local/bin/php';

// PHPUnit and Behat paths used by the official Moodle Docker environment.
$CFG->phpunit_dataroot = '/var/www/phpunitdata';
$CFG->phpunit_prefix = 't_';
$CFG->behat_wwwroot = 'http://webserver';
$CFG->behat_dataroot = '/var/www/behatdata';
$CFG->behat_prefix = 'b_';
$CFG->behat_faildump_path = '/var/www/behatfaildumps';
$CFG->behat_profiles = [
    'default' => [
        'browser' => getenv('MOODLE_DOCKER_BROWSER') ?: 'firefox',
        'wd_host' => 'http://selenium:4444/wd/hub',
    ],
];

require_once(__DIR__ . '/lib/setup.php');
