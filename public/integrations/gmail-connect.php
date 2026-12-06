<?php
require_once __DIR__.'/../../app/includes/bootstrap.php';
require_auth();
$client=env_value('GOOGLE_CLIENT_ID'); $redirect=env_value('GOOGLE_REDIRECT_URI');
if(!$client||!$redirect){flash('error','Gmail integration is not configured. Add Google OAuth credentials to .env first.');redirect('mail.php');}
$state=bin2hex(random_bytes(24)); $_SESSION['google_oauth_state']=$state;
$params=['client_id'=>$client,'redirect_uri'=>$redirect,'response_type'=>'code','scope'=>'openid email https://www.googleapis.com/auth/gmail.readonly','access_type'=>'offline','include_granted_scopes'=>'true','prompt'=>'consent','state'=>$state];
header('Location: https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query($params)); exit;
