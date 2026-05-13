<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$steps = get_substep_templates(1);
print_r($steps);
