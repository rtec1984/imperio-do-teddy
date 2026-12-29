<?php
$names=explode(' ','inicio acre rondonia trem amapa roraima sorte_reves para tocantins moto amazonas casinha maranhao paui sorte_reves ceara rio_grande_do_norte taxi paraiba pernambuco alagoas sorte_reves passeio sergipe bahia onibus mato_grosso goias sorte_reves mato_grosso_do_sul caminhao minas_gerais espirito_santo va_para_casinha rio_de_janeiro navio sorte_reves sao_paulo parana helicoptero santa_catarina sorte_reves aviao rio_grande_do_sul');
$values=[[120,10,50,220,350,450],[140,10,50,230,400,500],[160,10,50,240,450,550],[180,10,50,250,500,600],[200,20,100,340,650,850],[220,20,100,360,700,900],[240,20,100,380,750,950],[260,20,100,400,800,1000],[280,30,150,360,750,1050],[300,30,150,390,800,1100],[320,30,150,420,850,1150],[340,30,150,450,900,1200],[360,40,200,480,1050,1450],[380,40,200,520,1100,1500],[400,40,200,560,1150,1550],[420,40,200,600,1200,1600],[440,50,250,600,1200,1700],[460,50,250,650,1300,1800],[480,50,250,700,1400,1900],[500,50,250,750,1500,2000]];
$board=[];
foreach([null,0,0,-1,1,1,null,2,2,-1,3,null,3,4,null,5,5,-1,6,7,7,null,null,8,9,-1,10,11,null,12,-1,13,14,null,15,-1,null,16,17,-1,18,null,-1,19] as $i=>$v)$board[]=['name'=>$names[$i],'cost'=>$v===null?[]:($v<0?[200]:$values[$v])];
foreach(explode(' ','- verde verde - roxo verde - turquesa verde - turquesa - roxo vinho - amarelo vinho - azul amarelo laranja - - laranja azul - ouro ouro - ouro - rosa vermelho - azul - - marinho vermelho - marinho - - rosa') as $i=>$group)$board[$i]['group']=$group;

function route48($old){
 $byName=array_column($old,null,'name');
 $route=explode(' ','inicio tocantins roraima acre rio_de_janeiro paraiba bahia sorte_reves moto sorte_reves taxi parana casinha espirito_santo ceara pernambuco receba sorte_reves onibus sorte_reves caminhao pague minas_gerais rio_grande_do_sul passeio maranhao amapa trem sorte_reves navio sorte_reves mato_grosso_do_sul goias mato_grosso sergipe alagoas va_para_casinha helicoptero sorte_reves aviao sorte_reves para rondonia amazonas paui rio_grande_do_norte sao_paulo santa_catarina');
 $result=[];
 foreach($route as $name){
 $card=$byName[$name]??['name'=>$name,'cost'=>[],'group'=>'-'];
 if($name==='amazonas')$card['group']='vinho';
 if($name==='rondonia')$card['group']='turquesa';
 if(in_array($name,['tocantins','roraima','acre'],true))$card['group']='verde';
 $result[]=$card;
 }
 return $result;
}
$board=route48($board);
