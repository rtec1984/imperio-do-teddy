<?php
require __DIR__.'/engine.php';require __DIR__.'/board.php';
function verify($v,$m){if(!$v)throw new Exception("Falhou: $m");echo "OK $m\n";}
foreach($board as $i=>$b){check(file_exists(__DIR__.'/public/jogo/'.$b['name'].'.jpeg'));}
verify(count($board)===44,'44 casas e imagens');
function initial($count){
 global $board;$s=['p'=>[],'rules'=>['seconds'=>90,'start'=>200,'walk'=>100,'ride'=>50],'board'=>$board,'phase'=>'lobby','paused'=>false,'log'=>[],'limit'=>20,'round'=>1,'turn'=>0,'own'=>[]];
 for($i=0;$i<$count;$i++)$s['p'][]=['n'=>'P'.$i,'cash'=>3000,'x'=>0,'jail'=>0,'out'=>false,'buy'=>0,'block'=>0,'free'=>0];
 act($s,0,['a'=>'start']);return $s;}
$s=initial(2);$i=$s['turn'];$j=1-$i;
jail($s);startTurn($s);act($s,$i,['a'=>'pay']);verify($s['p'][$i]['cash']===3000-array_sum($s['dice'])*100&&$s['phase']==='roll'&&$s['p'][$i]['x']===11,'taxa calculada em lançamento separado');
jail($s);startTurn($s);$s['p'][$i]['free']=1;act($s,$i,['a'=>'free']);verify(!$s['p'][$i]['free']&&!$s['p'][$i]['jail'],'carta de saída');
$s['p'][$i]['cash']=3000;
do{jail($s);for($k=0;$k<3;$k++){startTurn($s);act($s,$i,['a'=>'try']);if($s['dice'][0]===$s['dice'][1])break;}if($k<3){$s=initial(2);$i=$s['turn'];$j=1-$i;}}while($k<3);
verify($s['p'][$i]['cash']===2900&&!$s['p'][$i]['jail'],'terceira falha desconta apenas 100');
$s['p'][$j]['jail']=1;$s['own']=[1=>[$j,1],3=>[$j,0]];$s['p'][$i]['x']=0;land($s,1);land($s,2);
verify($s['p'][$j]['cash']===3000&&$s['p'][$i]['cash']===2900,'confinado sem aluguel de estado e transporte');
$s['p'][$j]['jail']=0;$s['p'][$i]['x']=0;land($s,1);land($s,2);verify($s['p'][$j]['cash']===3150,'aluguéis voltam após a saída');
$s['phase']='roll';act($s,$i,['a'=>'trade','to'=>$j,'give'=>['cash'=>500,'items'=>[]],'want'=>['cash'=>0,'items'=>[1]]]);act($s,$j,['a'=>'accept']);verify($s['own'][1][0]===$i&&$s['p'][$j]['cash']===3650,'troca bilateral');
foreach($board as $l=>$b)if($b['group']==='verde'&&$l!==1)$s['own'][$l]=[$i,0];act($s,$i,['a'=>'build','k'=>1]);act($s,$i,['a'=>'sell','k'=>1]);verify($s['p'][$i]['cash']===2225,'construção e revenda pela metade');
foreach([2,6] as $count){
 for($game=0;$game<15;$game++){
 $s=initial($count);
 for($run=0;$run<2000&&$s['phase']!=='over';$run++){
 $t=$s['turn'];$q=$s['p'][$t];$a=match($s['phase']){'roll'=>'roll','end'=>'end','debt'=>'bankrupt','jail'=>'try','offer'=>$q['cash']>500&&random_int(0,1)?'buy':'pass','auction'=>'timeout'};
 if($s['phase']==='auction'&&$q['cash']>$s['auction']['price'])act($s,$t,['a'=>'bid','value'=>$s['auction']['price']+1]);
 act($s,$t,['a'=>$a]);}
 check($s['phase']==='over');}
 verify(true,"15 partidas completas com $count jogadores");
}

