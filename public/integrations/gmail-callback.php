<?php
require_once __DIR__.'/../../app/includes/bootstrap.php';
require_auth();
if(!hash_equals($_SESSION['google_oauth_state']??'',$_GET['state']??'')){flash('error','Gmail connection could not be verified. Please try again.');redirect('mail.php');}
unset($_SESSION['google_oauth_state']);
if(isset($_GET['error'])){flash('error','Google authorization was not completed: '.($_GET['error_description']??$_GET['error']));redirect('mail.php');}
$ch=curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['client_id'=>env_value('GOOGLE_CLIENT_ID'),'client_secret'=>env_value('GOOGLE_CLIENT_SECRET'),'code'=>$_GET['code']??'','grant_type'=>'authorization_code','redirect_uri'=>env_value('GOOGLE_REDIRECT_URI')]),CURLOPT_TIMEOUT=>30]);
$raw=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);$tokens=json_decode((string)$raw,true)?:[];
if($status>=300||empty($tokens['access_token'])){flash('error','Google sign-in failed. Check the Google OAuth client and redirect URI.');redirect('mail.php');}
require_once __DIR__.'/../../app/services/GmailService.php';
(new GmailService())->saveTokens($tokens);
flash('success','Gmail connected. You can now sync your Inbox.');
redirect('mail.php');
