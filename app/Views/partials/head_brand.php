<?php
/**
 * Favicon, iconos de inicio (PWA / iOS) y pantallas splash.
 * Assets en public/assets/img/brand/ (fondo negro, logo blanco desde logo.svg).
 */
$brandBase = 'assets/img/brand';
?>
<link rel="icon" href="<?= base_url('favicon.ico') ?>" sizes="32x32">
<link rel="icon" href="<?= base_url('favicon.svg') ?>" type="image/svg+xml">
<link rel="icon" type="image/png" sizes="32x32" href="<?= base_url($brandBase . '/favicon-32x32.png') ?>">
<link rel="icon" type="image/png" sizes="16x16" href="<?= base_url($brandBase . '/favicon-16x16.png') ?>">
<link rel="apple-touch-icon" sizes="180x180" href="<?= base_url($brandBase . '/apple-touch-icon.png') ?>">
<link rel="manifest" href="<?= base_url('site.webmanifest') ?>">
<meta name="theme-color" content="#000000">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black">
<meta name="apple-mobile-web-app-title" content="Obra">
<link rel="apple-touch-startup-image" media="(device-width: 430px) and (device-height: 932px) and (-webkit-device-pixel-ratio: 3)" href="<?= base_url($brandBase . '/apple-splash-1284x2778.png') ?>">
<link rel="apple-touch-startup-image" media="(device-width: 393px) and (device-height: 852px) and (-webkit-device-pixel-ratio: 3)" href="<?= base_url($brandBase . '/apple-splash-1170x2532.png') ?>">
<link rel="apple-touch-startup-image" media="(device-width: 375px) and (device-height: 667px) and (-webkit-device-pixel-ratio: 2)" href="<?= base_url($brandBase . '/apple-splash-750x1334.png') ?>">
<link rel="apple-touch-startup-image" media="(device-width: 414px) and (device-height: 896px) and (-webkit-device-pixel-ratio: 3)" href="<?= base_url($brandBase . '/apple-splash-1242x2688.png') ?>">
<link rel="apple-touch-startup-image" media="(device-width: 1024px) and (device-height: 1366px) and (-webkit-device-pixel-ratio: 2)" href="<?= base_url($brandBase . '/apple-splash-2048x2732.png') ?>">
<link rel="apple-touch-startup-image" media="(device-width: 834px) and (device-height: 1194px) and (-webkit-device-pixel-ratio: 2)" href="<?= base_url($brandBase . '/apple-splash-1536x2048.png') ?>">
