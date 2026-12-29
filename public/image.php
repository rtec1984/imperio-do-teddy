<?php
header('Content-Type: text/plain; charset=utf-8');
$dir=__DIR__.'/../data';
$secret=getenv('TEDDY_ADMIN')?:trim(@file_get_contents("$dir/admin.txt")?:'');
if(($_SERVER['HTTP_X_GAME']??'')!=='1'||strlen($secret)<12||!hash_equals($secret,$_POST['password']??''))exit('Acesso negado.');
$name=$_POST['name']??'';
if(!preg_match('/^[a-zA-Z_0-9]+\.(png|jpe?g)$/D',$name)||!is_file(__DIR__.'/jogo/'.$name))exit('Imagem inválida.');
$file=$_FILES['image']['tmp_name']??'';
if(!is_uploaded_file($file)||filesize($file)>12000000)exit('Confira o tamanho do arquivo.');
$info=@getimagesize($file);
if(!$info||$info[2]!== (str_ends_with($name,'.png')?IMAGETYPE_PNG:IMAGETYPE_JPEG))exit('Use o mesmo formato da imagem original.');
if(!copy(__DIR__.'/jogo/'.$name,$dir.'/'.$name.'.bak'))exit('Falha no backup.');
echo move_uploaded_file($file,__DIR__.'/jogo/'.$name)?'Imagem atualizada.':'Falha ao gravar.';
