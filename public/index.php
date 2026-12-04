<?php require_once __DIR__.'/../app/includes/bootstrap.php'; if(current_user()) redirect('dashboard.php'); redirect('auth/login.php');
