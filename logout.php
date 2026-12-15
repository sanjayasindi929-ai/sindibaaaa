<?php
require __DIR__ . '/../config/database.php';
$_SESSION = [];
session_destroy();
session_start();
flash('Kamu sudah keluar.');
redirect(BASE . '/index.php?page=home');
