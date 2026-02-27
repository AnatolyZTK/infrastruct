<?php
header('Content-Type: text/html; charset=utf-8');
echo '<h1>PHP + Docker</h1>';
echo '<p>Код примонтирован через volume. MySQL доступен по хосту <code>mysql</code>.</p>';
echo '<p>PHP ' . phpversion() . '</p>';
