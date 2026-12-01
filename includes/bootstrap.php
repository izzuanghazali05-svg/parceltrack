<?php
// P4: never show technical errors to users, write them to a log instead
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../logs/app.log');
error_reporting(E_ALL);

set_exception_handler(function ($ex) {
    error_log('Uncaught exception: ' . $ex->getMessage() . ' in ' . $ex->getFile() . ':' . $ex->getLine());
    http_response_code(500);
    exit('Something went wrong. Please try again later.');
});