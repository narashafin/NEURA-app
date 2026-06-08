<?php
/**
 * NEURA - logout.php
 * Endpoint: GET atau POST /php/logout.php
 * Fungsi : Hapus session dan redirect ke halaman login
 */

require_once __DIR__ . '/session.php';

destroySession();

header('Location: /NEURA-app/index.php');
exit;
