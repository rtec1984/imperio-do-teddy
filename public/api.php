<?php
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
require __DIR__.'/../engine.php';require __DIR__.'/../board.php';
function send($data){exit(json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE));}
function saveFile($path,$obj){$tmp=$path.'.tmp';check(file_put_contents($tmp,json_encode($obj,JSON_THROW_ON_ERROR))!==false&&rename($tmp,$path),'Erro ao salvar.');}
try{
check($_SERVER['REQUEST_METHOD']==='POST'&&($_SERVER['HTTP_X_GAME']??'')==='1');
$in=json_decode(file_get_contents('php://input',false,null,0,32768),true,18,JSON_THROW_ON_ERROR);
$a=$in['a'];$dir=__DIR__.'/../data';$lock=fopen("$dir/lock",'c');check($lock&&flock($lock,LOCK_EX));
$cfg="$dir/settings.json";$rules=is_file($cfg)?json_decode(file_get_contents($cfg),true):['cash'=>3000,'seconds'=>90,'max'=>6,'start'=>200,'ride'=>50,'walk'=>100,'blocked'=>[],'board'=>$board];
$baseline="$dir/ranking-reset-01.json";
if(!is_file($baseline)){
 $previous=[];
 foreach(glob("$dir/*.room") as $existing){
 $old=json_decode(file_get_contents($existing),true);
 if(($old['phase']??'')==='over')$previous[]=$old['code'];
 }
 saveFile($baseline,$previous);
}
$excluded=json_decode(file_get_contents($baseline),true);
$rules['board']=route48($rules['board']);

$marker="$dir/archived-tests-20261229.json";
if(!is_file($marker)){
 $archived=[];
 foreach(glob("$dir/*.room") as $oldFile){
 $prior=json_decode(file_get_contents($oldFile),true);
 if(!$prior||$prior['phase']==='over')continue;
 check(rename($oldFile,$oldFile.'.test-20261229'),'Erro ao arquivar sala.');
 $archived[]=basename($oldFile);
 }
 saveFile($marker,$archived);
}
$adminEmail=getenv('TEDDY_ADMIN_EMAIL')?:trim(@file_get_contents("$dir/admin_email.txt")?:'');
check(filter_var($adminEmail,FILTER_VALIDATE_EMAIL),'E-mail administrativo não configurado.');
$tokFile="$dir/admin_token.json";
$sessFile="$dir/admin_session.json";
$sessTtl=8*3600;
if($a==='admin_send_token'){
 $prev=is_file($tokFile)?json_decode(file_get_contents($tokFile),true):null;
 if(is_array($prev)&&time()-($prev['sent']??0)<30)send(['ok'=>true,'message'=>'Aguarde 30 segundos antes de gerar outro token.']);
 $token=strtoupper(bin2hex(random_bytes(8)));
 saveFile($tokFile,['hash'=>hash('sha256',$token),'exp'=>time()+900,'sent'=>time()]);
 $link='https://teddy.desenvolvedores.dev.br/admin.html?token='.$token;
 $subj='=?UTF-8?B?'.base64_encode('Token de acesso · Gestão do Império do Teddy').'?=';
 $body="Seu token de acesso administrativo (uso único, válido por 15 minutos):\n\n$token\n\nOu acesse diretamente pelo link:\n$link\n\nApós entrar, sua sessão fica ativa por 8 horas a partir do último acesso.";
 $hdr="From: nao-responda@desenvolvedores.dev.br\r\nContent-Type: text/plain; charset=UTF-8\r\n";
 $sent=false;
 if(function_exists('popen')){
  $pipe=@popen('/usr/sbin/sendmail -t -i','w');
  if(is_resource($pipe)){
   $msg="To: $adminEmail\r\nFrom: nao-responda@desenvolvedores.dev.br\r\nSubject: $subj\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n$body\r\n";
   fwrite($pipe,$msg);
   $sent=(pclose($pipe)===0);
  }
 }
 if(!$sent){
  throw new Exception('Não foi possível enviar o e-mail via sendmail. Use SMTP autenticado.');
 }
 send(['ok'=>true,'message'=>'Token enviado para o e-mail autorizado.']);
}
if($a==='admin_login_token'){
 $tok=strtoupper(trim((string)($in['token']??'')));
 check(preg_match('/^[A-F0-9]{16}$/D',$tok),'Token inválido.');
 check(is_file($tokFile),'Gere um novo token de acesso.');
 $rec=json_decode(file_get_contents($tokFile),true);
 check(is_array($rec)&&time()<=($rec['exp']??0)&&hash_equals($rec['hash']??'',hash('sha256',$tok)),'Token inválido ou expirado. Gere um novo.');
 @unlink($tokFile);
 $sid=bin2hex(random_bytes(32));
 saveFile($sessFile,['hash'=>hash('sha256',$sid),'last'=>time()]);
 send(['ok'=>true,'session'=>$sid]);
}
if($a==='admin_logout'){
 $sid=(string)($in['session']??'');
 if($sid&&is_file($sessFile)){
  $rec=json_decode(file_get_contents($sessFile),true);
  if(is_array($rec)&&hash_equals($rec['hash']??'',hash('sha256',$sid)))@unlink($sessFile);
 }
 send(['ok'=>true]);
}
$admin=$a==='admin';
if($admin){
 $sid=(string)($in['session']??'');
 check(preg_match('/^[a-f0-9]{64}$/D',$sid)&&is_file($sessFile),'Sessão expirada ou inválida. Gere um novo token de acesso.');
 $rec=json_decode(file_get_contents($sessFile),true);
 check(is_array($rec)&&time()-($rec['last']??0)<=$sessTtl&&hash_equals($rec['hash']??'',hash('sha256',$sid)),'Sessão expirada após 8h sem acesso. Gere um novo token.');
 $rec['last']=time();saveFile($sessFile,$rec);
 if(!empty($in['deleteRoom'])&&preg_match('/^[A-F0-9]{8}$/D',$in['deleteRoom'])){
  $del="$dir/".$in['deleteRoom'].".room";if(is_file($del))@unlink($del);
 }
 if(isset($in['rules'])){
 $new=$in['rules'];
 $spec=['cash'=>[1,999999],'seconds'=>[15,600],'max'=>[2,6],'start'=>[0,9999],'ride'=>[0,9999],'walk'=>[0,9999],'auction_open_pct'=>[10,200],'bank_sell_pct'=>[10,100],'trade_min_pct'=>[50,200],'trade_max_mult'=>[1,50],'jail_mult'=>[10,1000],'jail_fail_fee'=>[0,5000],'card_free'=>[0,5000],'card_block'=>[0,5000],'card_buy'=>[0,5000]];
 foreach($spec as $k=>[$min,$max]){
  if(!array_key_exists($k,$new))continue;
  check(is_int($new[$k])&&$new[$k]>=$min&&$new[$k]<=$max,"Valor inválido em $k");
  $rules[$k]=$new[$k];
 }
 foreach($rules['board'] as $i=>$b)foreach($b['cost'] as $j=>$val){$v=$new['board'][$i]['cost'][$j];check(is_int($v)&&$v>0&&$v<=99999);$rules['board'][$i]['cost'][$j]=$v;}
 $rules['blocked']=array_values(array_filter($new['blocked'],fn($x)=>is_string($x)&&preg_match('/^[a-f0-9]{64}$/D',$x)));saveFile($cfg,$rules);}
}
if($admin||$a==='list'){
 $rooms=[];$rank=[];
 foreach(glob("$dir/*.room") as $file){
 $s=json_decode(file_get_contents($file),true);if(!$s)continue;if(expireGame($s)){$s['v']++;saveFile($file,$s);}
 if($admin||($s['public']&&$s['phase']==='lobby'&&count($s['p'])<$s['rules']['max']))$rooms[]=['code'=>$s['code'],'phase'=>$s['phase'],'round'=>$s['round']??1,'paused'=>!empty($s['paused']),'public'=>!empty($s['public']),'players'=>array_column($s['p'],'n'),'ids'=>$admin?array_column($s['p'],'hash'):[],'limit'=>$s['limit'],'duration'=>$s['duration']??0];
 if($s['phase']==='over'&&!in_array($s['code'],$excluded,true))addRank($rank,$s);
 }
 usort($rank,fn($a,$b)=>[$b['wins'],$b['cash'],$b['rounds']]<=>[$a['wins'],$a['cash'],$a['rounds']]);
 $outRules=$admin?array_merge(['auction_open_pct'=>100,'bank_sell_pct'=>50,'trade_min_pct'=>100,'trade_max_mult'=>10,'jail_mult'=>100,'jail_fail_fee'=>100,'card_free'=>150,'card_block'=>200,'card_buy'=>600],$rules):null;
 send(['images'=>$admin?array_map('basename',glob(__DIR__.'/jogo/*')):[],'rules'=>$outRules,'rooms'=>$rooms,'rank'=>$rank,'resume'=>preg_match('/^[A-F0-9]{8}$/D',$in['last']??'')&&is_file($dir.'/'.$in['last'].'.room')]);
}
$key=$in['key'];check(preg_match('/^[a-f0-9]{32}$/D',$key));$hash=hash('sha256',$key);check(!in_array($hash,$rules['blocked'],true),'Acesso bloqueado.');
$new=$a==='create';$code=$new?strtoupper(bin2hex(random_bytes(4))):$in['code'];
check(preg_match('/^[A-F0-9]{8}$/D',$code),'Confira o código da sala.');$path="$dir/$code.room";
if($new){
 $initial=$in['playlist']??'';check(is_string($initial)&&($initial===''||preg_match('/^[a-zA-Z0-9_-]{10,100}$/D',$initial)),'Playlist inválida.');
 check(!file_exists($path)&&in_array($in['mode'],[0,10,20,120,-10,-60],true));
 $s=['playlist'=>$initial,'code'=>$code,'public'=>!!$in['public'],'limit'=>max(0,$in['mode']),'duration'=>max(0,-$in['mode'])*60,'phase'=>'lobby','turn'=>0,'v'=>0,'round'=>1,'own'=>[],'p'=>[],'log'=>[],'chat'=>[],'paused'=>false,'dice'=>[1,1],'card'=>'inicio','board'=>$rules['board'],'rules'=>$rules];unset($s['rules']['blocked'],$s['rules']['board']);
}else{if(!is_file($path)&&is_file($path.'.test-20261229'))send(['closed'=>true,'code'=>$code]);check(is_file($path),'Sala não encontrada.');$s=json_decode(file_get_contents($path),true);}
$id=array_search($hash,array_column($s['p'],'hash'),true);$dirty=false;
if($s['phase']==='abandoned'||($id!==false&&!empty($s['p'][$id]['left'])))send(['closed'=>true,'code'=>$code]);
if($id===false){
 check($new||$a==='join','Entre na sala novamente.');
 check($s['phase']==='lobby'&&count($s['p'])<$s['rules']['max'],'Sala cheia ou já iniciada.');
 $n=trim($in['name']);$d=$in['dog'];check($n!==''&&strlen($n)<=80&&!in_array($n,array_column($s['p'],'n')),'Escolha outro nome.');
 check(in_array($d,explode(' ','teddy mel cherry cindy clara kiara'),true)&&!in_array($d,array_column($s['p'],'d')),'Este cãozinho já foi escolhido.');
 $id=count($s['p']);$email=strtolower(trim((string)($in['email']??'')));$s['p'][]=compact('hash','n','d')+['email'=>$email,'cash'=>$s['rules']['cash'],'x'=>0,'out'=>false,'jail'=>0,'free'=>0,'buy'=>0,'block'=>0];$dirty=true;
}elseif(expireGame($s)){$dirty=true;}elseif($a==='withdraw'){
 withdrawPlayer($s,$id);$s['v']++;saveFile($path,$s);send(['closed'=>true,'code'=>$code]);
}elseif(!$s['paused']&&!in_array($s['phase'],['lobby','over'])&&time()>=$s['until']){
 act($s,$s['turn'],['a'=>'timeout']);$dirty=true;
}elseif($a==='poll'&&botTick($s)){$dirty=true;}elseif($a==='playlist'){
 check($id===($s['host']??0),'Somente o anfitrião pode alterar a playlist.');
 $list=$in['playlist']??null;
 check(is_string($list)&&($list===''||preg_match('/^[a-zA-Z0-9_-]{10,100}$/D',$list)),'Playlist inválida.');
 $s['playlist']=$list;saveFile($path,$s);
}elseif($a==='chat'){
 $m=trim($in['text']);check(strlen($m)<=600&&$m!=='');
 $norm=mb_strtolower($m,'UTF-8');
 $norm=strtr($norm,['á'=>'a','à'=>'a','ã'=>'a','â'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','í'=>'i','ì'=>'i','î'=>'i','ï'=>'i','ó'=>'o','ò'=>'o','õ'=>'o','ô'=>'o','ö'=>'o','ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c','0'=>'o','1'=>'i','3'=>'e','4'=>'a','5'=>'s','@'=>'a','$'=>'s']);
 $norm=preg_replace('/(.)\1{2,}/','$1',$norm);
 $normClean=preg_replace('/[^a-z\s]/',' ',$norm);
 $bad='/\b(porra|caralho|puta|puto|merda|bosta|foda|foder|fodase|foda-se|cuzao|cusao|arrombado|arrombada|viado|bicha|desgraca|desgracado|fdp|pqp|vsf|tnc|vtnc|krl|crl|corno|cornudo|vagabunda|vagabundo|piranha|otario|idiota|imbecil|burro|retardado|matar|mate|morra|morrer|morte|assassin|esfaque|atirar|tiro|suicid|estupr|espanc|bater\s+em|quebrar\s+a\s+cara|te\s+pego|vou\s+te)\b/i';
 check(!preg_match($bad,$normClean),'Mensagem bloqueada: mantenha o respeito no chat (sem palavrões ou violência).');
 $s['p'][$id]['stats']['chat']=($s['p'][$id]['stats']['chat']??0)+1;$s['chat'][]=$s['p'][$id]['n'].' • '.$m;$s['chat']=array_slice($s['chat'],-35);saveFile($path,$s);
}elseif(!in_array($a,['join','poll'])){
 check($a!=='timeout'&&$in['v']===$s['v'],'A partida mudou. Tente de novo.');if(in_array($a,['addBot','removeBot'],true))seatBot($s,$id,$in);else act($s,$id,$in);$dirty=true;
}
if($dirty){$s['v']++;saveFile($path,$s);}
if(isset($s['p'][$id]))$s['assets']=playerAssets($s,$id);
foreach($s['p'] as $i=>$u){unset($s['p'][$i]['hash']);if($i!==$id){$s['p'][$i]['buy']=0;$s['p'][$i]['block']=0;}}unset($s['deck']);
if(($s['phase']??'')==='debt' && $s['turn']===$id)$s['bankPlan']=bankPlan($s);
$s['elapsed']=elapsedGame($s);send($s+['me'=>$id,'now'=>time()]);
}catch(Throwable $e){send(['error'=>get_class($e)===Exception::class?$e->getMessage():'Pedido inválido.']);}


