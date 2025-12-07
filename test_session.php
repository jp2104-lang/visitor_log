<?php
session_start();

if (!isset($_SESSION['test'])) {
    $_SESSION['test'] = "Hello!";
    echo "Session NOT set. Setting now...";
} else {
    echo "Session works! Value: " . $_SESSION['test'];
}
