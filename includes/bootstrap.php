<?php
session_start();
require_once __DIR__.'/../config/database.php';
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function user(){return $_SESSION['user']??null;}
function login_required(){if(!user()){header('Location: index.php?page=login');exit;}}
function role_required($roles){login_required();if(!in_array(user()['role'],$roles,true)){http_response_code(403);exit('Accès interdit : rôle insuffisant.');}}
function csrf_token(){if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf'];}
function csrf_check(){if(!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')){http_response_code(419);exit('Formulaire expiré. Rechargez la page.');}}
function flash($msg){$_SESSION['flash']=$msg;}
function get_flash(){if(isset($_SESSION['flash'])){$m=$_SESSION['flash'];unset($_SESSION['flash']);return $m;}return null;}
function go($page){header('Location: index.php?page='.$page);exit;}
