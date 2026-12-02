<?php


echo password_hash('!@#QWEasdzxc', PASSWORD_DEFAULT), PHP_EOL;

var_dump(password_verify('!@#QWEasdzxc', '$2y$10$2cC2as5s7S4gRc7cvBWsk.ddHHVTkaSj89ehL/lKhZS7miO/d2Wma'));