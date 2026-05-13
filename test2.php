<?php
require_once 'includes/config.php';
$res = $conn->query("SELECT * FROM substep_templates");
if ($res) {
    while($row = $res->fetch_assoc()) {
        print_r($row);
    }
} else {
    echo $conn->error;
}
