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
$admin=$a==='admin';
if($admin){
 $secret=getenv('TEDDY_ADMIN')?:trim(@file_get_contents("$dir/admin.txt")?:'');
 check(strlen($secret)>=12&&hash_equals($secret,$in['password']),'Configure ou confira a senha administrativa.');
 if(isset($in['rules'])){
 $new=$in['rules'];
 foreach(['cash'=>[1,999999],'seconds'=>[15,600],'max'=>[2,6],'start'=>[0,9999],'ride'=>[0,9999],'walk'=>[0,9999]] as $k=>[$min,$max]){check(is_int($new[$k])&&$new[$k]>=$min&&$new[$k]<=$max,"Valor inválido em $k");$rules[$k]=$new[$k];}
 foreach($rules['board'] as $i=>$b)foreach($b['cost'] as $j=>$val){$v=$new['board'][$i]['cost'][$j];check(is_int($v)&&$v>0&&$v<=99999);$rules['board'][$i]['cost'][$j]=$v;}
 $rules['blocked']=array_values(array_filter($new['blocked'],fn($x)=>is_string($x)&&preg_match('/^[a-f0-9]{64}$/D',$x)));saveFile($cfg,$rules);}
}
if($admin||$a==='list'){
 $rooms=[];$rank=[];
 foreach(glob("$dir/*.room") as $file){
 $s=json_decode(file_get_contents($file),true);if(!$s)continue;if(expireGame($s)){$s['v']++;saveFile($file,$s);}
 if($admin||($s['public']&&$s['phase']==='lobby'&&count($s['p'])<$s['rules']['max']))$rooms[]=['code'=>$s['code'],'phase'=>$s['phase'],'players'=>array_column($s['p'],'n'),'ids'=>$admin?array_column($s['p'],'hash'):[],'limit'=>$s['limit'],'duration'=>$s['duration']??0];
 if($s['phase']==='over'&&!in_array($s['code'],$excluded,true))addRank($rank,$s);
 }
 usort($rank,fn($a,$b)=>[$b['wins'],$b['cash'],$b['rounds']]<=>[$a['wins'],$a['cash'],$a['rounds']]);send(['images'=>$admin?array_map('basename',glob(__DIR__.'/jogo/*')):[],'rules'=>$admin?$rules:null,'rooms'=>$rooms,'rank'=>$rank,'resume'=>preg_match('/^[A-F0-9]{8}$/D',$in['last']??'')&&is_file($dir.'/'.$in['last'].'.room')]);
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
foreach($s['p'] as $i=>$u){unset($s['p'][$i]['hash']);if($i!==$id){$s['p'][$i]['buy']=0;$s['p'][$i]['block']=0;}}unset($s['deck']);
$s['elapsed']=elapsedGame($s);send($s+['me'=>$id,'now'=>time()]);
}catch(Throwable $e){send(['error'=>get_class($e)===Exception::class?$e->getMessage():'Pedido inválido.']);}


