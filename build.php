<?php
#gaku-ura lib for static 1.1.0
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
function build_page(string $project_name, string $html_file, array $replace):array{
	$conf = new GakuUra();
	return $conf->htmlf($project_name, $html_file, $replace, true);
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
	if(!is_dir($from)) return -1;
	mkdir($dist, 0777, true);
	mkdir($src.'/css', 0777, true);
	mkdir($src.'/js', 0777, true);
	$replace = ['VERSION'=>GAKU_URA_VERSION];
	foreach($conf->config as $k=>$v) $replace[strtoupper($k)]=$v;
	#htmlページ
	foreach(scandir($conf->data_dir.'/home/html') as $f){
		if (is_file($conf->data_dir.'/home/html/'.$f)){
			$html = $dist.'/index.html';
			if (!str_starts_with($f, 'index.')){
				$d = $dist.'/'.rreplace(rreplace($f,'.md'),'.html');
				if(!file_exists($d)) mkdir($d,0777,true);
				$html = $d.'/index.html';
			}
			$replace['U_ROOT'] = relative_path($dist, $html);
			$set = build_page('home', $f, $replace);
			if($set===[]) continue;
			$css_url = $src_uri.'/css/'.substr(encode_a(pass($set['css'])),-64).'.css';
			$js_url = $src_uri.'/js/'.substr(encode_a(pass($set['js'])),-64).'.js';
			$replace['CSS_URL'] = $replace['U_ROOT'].lreplace($css_url,'/');
			$replace['js_URL'] = $replace['U_ROOT'].lreplace($js_url,'/');
			if($set['css']) file_put_contents($dist.$css_url, $set['css'], LOCK_EX);
			if($set['js']) file_put_contents($dist.$js_url, $set['js'], LOCK_EX);
			$content = $set['html'];
			foreach($replace as $k=>$v) $content=str_replace('{'.$k.'}',$v,$content);
			file_put_contents($html, $content, LOCK_EX);
		}
	}
	copy_path($from, $dist);
	return 0;
}
exit(main($argc, $argv));
