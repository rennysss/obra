<?php

/**
 * Entrada cuando el DocumentRoot (o la URL) apunta a la raíz del proyecto, p. ej. http://localhost:8888/obra/
 * Sin esto, Apache puede responder 403 (sin índice y sin listar directorio).
 * El front controller real sigue siendo public/index.php.
 */
chdir(__DIR__ . DIRECTORY_SEPARATOR . 'public');
require __DIR__ . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'index.php';
