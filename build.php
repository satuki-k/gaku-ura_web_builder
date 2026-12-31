<?php
#gaku-ura lib for static 1.2.1
require __DIR__ .'/gaku-ura/conf/conf.php';
#特別にローカルで開けるように相対パス
function relative_path(string $root, string $path):string{
	$r = str_replace('\\', '/', $root);
	$p = str_replace('\\', '/', dirname($path));
	$r = rreplace($r, '/');
	$p = rreplace($p, '/');
	$u = lreplace($p, $r);
	$l = explode('/', $u);
	return str_repeat('../', count($l)-1);
}
function fix_url(string &$content, string $u_root):void{
	foreach ([' href="',' src="'] as $a){
		foreach ([$u_root,''] as $u){
			$s = $a.$u.'?Page=';
			while (($p=subrpos($s,'"',$content)) !== ''){
				$idi = strpos($p, '#');
				$id = '';
				$ur = $p;
				if ($idi !== false){
					$id = substr($ur,$idi);
					$ur = substr($ur,0,$idi);
				}
				$t = $a.$u_root.str_replace('::','/',$ur).$id.'"';
				$content = str_replace($s.$p.'"', $t, $content);
			}
		}
	}
}
function build_page(object &$conf, string $project_name, ?string $html_file, array &$replace, string $dist, string $html):bool{
	$conf->u_root = $replace['U_ROOT'];
	$set = $conf->htmlf($project_name, $html_file, $replace, true);
	if(!$set) return false;
	$css_url = $replace['SRC_URI'].'/css/'.substr(encode_a(pass($set['css'])),-64).'.css';
	$js_url = $replace['SRC_URI'].'/js/'.substr(encode_a(pass($set['js'])),-64).'.js';
	$replace['CSS_URL'] = $replace['U_ROOT'].lreplace($css_url,'/');
	$replace['JS_URL'] = $replace['U_ROOT'].lreplace($js_url,'/');
	if($set['css']) file_put_contents($dist.$css_url, $set['css'], LOCK_EX);
	if($set['js']) file_put_contents($dist.$js_url, $set['js'], LOCK_EX);
	$content = $set['html'];
	foreach($replace as $k=>$v) $content=str_replace('{'.$k.'}',$v,$content);
	fix_url($content, $replace['U_ROOT']);
	file_put_contents($html, $content, LOCK_EX);
	return true;
}
function build_home(object &$conf, array &$replace, string $dist):bool{
	$is_ok = false;
	$html_dir = $conf->data_dir.'/home/html';
	foreach(path_list($html_dir) as $f){
		$b = basename($f);
		if(!is_file($f)||strpos($b,'.')===false) continue;
		$x = substr($b,strrpos($b,'.')+1);
		if(!in_array($x,['html','md'],true)) continue;
		$u = lreplace(lreplace($f,$html_dir),'/');
		$html = $dist.'/index.html';
		# 表層ではない、またはトップページではない
		if (strpos($u,'/')!==false || !in_array($u,['index.html','index.md'],true)){
			$d = $dist.'/'.rreplace($u,'.'.$x);
			if(!file_exists($d)) mkdir($d,0777,true);
			$html = $d.'/index.html';
		} elseif (in_array($u,['index.html','index.md'],true)){
			$is_ok = true;
		}
		$replace['U_ROOT'] = relative_path($dist,$html);
		build_page($conf,'home',str_replace('/','::',lreplace(lreplace(rreplace($f,'.'.$x),$html_dir),'/')),$replace,$dist,$html);
	}
	return $is_ok;
}
function main(int $argc, array $argv):int{
	$conf = new GakuUra();
	$u_root = '/'.lreplace(rreplace($conf->config['u_root']??'','/'),'/');
	if($u_root==='//'||$u_root==='/') $u_root='';
	$dist = $conf->d_root.'/'.($conf->config['dis_dir']??'dist');
	rmdir_all($dist);
	$dist .= $u_root;
	$from = $conf->d_root.'/'.($conf->config['public_dir']??'public');
	$src_uri = '/'.($conf->config['src_dir']??'src');
	$src = $dist.$src_uri;
	mkdir($dist, 0777, true);
	mkdir($src.'/css', 0777, true);
	mkdir($src.'/js', 0777, true);
	$replace = ['VERSION'=>GAKU_URA_VERSION,'SRC_URI'=>$src_uri];
	foreach($conf->config as $k=>$v) $replace[strtoupper($k)]=$v;
	#htmlページ
	build_home($conf, $replace, $dist);
	#エラーページ(エラーページだけはパスが変化するので絶対パスでURL指定する)
	$replace['U_ROOT'] = $u_root.'/';
	if($replace['U_ROOT']==='//') $replace['U_ROOT']='/';
	foreach(['HERE'=>'','GAKU_URA_VERSION'=>GAKU_URA_VERSION,'PERHAPS'=>'/','REASON'=>'アクセス拒否または無効なURLです。']as$k=>$v)$replace[$k]=$v;
	if (build_page($conf, '404', null, $replace, $dist, $dist.'/404.html')){
		copy($dist.'/404.html', $dist.'/403.html');
	}
	if(is_dir($from)) copy_path($from,$dist);
	return 0;
}
exit(main($argc, $argv));
