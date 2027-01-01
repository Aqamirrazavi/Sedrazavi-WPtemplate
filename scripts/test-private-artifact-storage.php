<?php
define('ABSPATH', __DIR__ . '/');
class WP_Error { private $code; public function __construct($code) {$this->code=$code;} public function get_error_code(){return $this->code;} }
function is_wp_error($v){return $v instanceof WP_Error;}
function absint($v){return abs((int)$v);}
function sanitize_file_name($v){return preg_replace('/[^A-Za-z0-9._-]/','-',(string)$v);}
function wp_json_encode($v){return json_encode($v);}
function wp_salt($scheme='auth'){return 'test-only-secret-with-more-than-thirty-two-bytes-for-hmac';}
function home_url($p='/'){return 'https://site-a.example'.$p;}
require_once __DIR__.'/../elementor-addon-suite/includes/packaging/class-private-artifact-storage.php';
function check_it($ok,$label){if(!$ok){fwrite(STDERR,"FAIL: $label\n");exit(1);}echo "PASS: $label\n";}
$root=sys_get_temp_dir().'/uas-artifact-'.bin2hex(random_bytes(5)); $web=$root.'/public'; $private=$root.'/private';
mkdir($web,0700,true); $_SERVER['DOCUMENT_ROOT']=$web; $source=$root.'/sample.zip'; file_put_contents($source,'zip payload');
$s=new \UniversalElementorSuite\Packaging\Private_Artifact_Storage($private);
$a=$s->store($source,'sample.zip',17,3600);
check_it(!empty($a['success']),'stores artifact'); check_it(preg_match('/^[a-f0-9]{48}$/',$a['artifact_id']),'uses opaque random ID');
check_it(strpos(realpath($private),realpath($web).DIRECTORY_SEPARATOR)!==0,'stores outside webroot');
check_it((fileperms($private)&0777)===0700,'restricts directory permissions');
$stage=$s->create_staging_file();
check_it(is_string($stage) && is_file($stage),'allocates private staging file');
check_it(dirname(realpath($stage))===realpath($private),'staging file is directly inside private root');
check_it(strpos(realpath($stage),realpath($web).DIRECTORY_SEPARATOR)!==0,'staging file is outside webroot');
check_it((fileperms($stage)&0777)===0600,'staging file permissions are 0600');
check_it($s->discard_staging_file($stage) && !file_exists($stage),'staging file can be safely discarded');

$destination_root=$root.'/plugin-destination'; mkdir($destination_root,0700,true);
$install_stage=$s->create_install_staging_directory($destination_root);
check_it(is_string($install_stage) && is_dir($install_stage),'allocates private install staging directory');
check_it(dirname(realpath($install_stage))===realpath($private),'install staging directory is directly inside private root');
check_it(strpos(realpath($install_stage),realpath($web).DIRECTORY_SEPARATOR)!==0,'install staging directory is outside webroot');
$private_stat=stat($install_stage); $destination_stat=stat($destination_root);
check_it($private_stat['dev']===$destination_stat['dev'],'install staging shares destination filesystem for atomic promotion');
file_put_contents($install_stage.'/probe.php','<?php // staged only');
check_it($s->discard_install_staging_directory($install_stage) && !file_exists($install_stage),'private install staging directory can be safely discarded');

$r=$s->resolve($a['artifact_id'],17); check_it(!is_wp_error($r)&&file_get_contents($r['path'])==='zip payload','owner resolves intact artifact');
$meta_path=dirname($r['path']).'/metadata.json';
$original_meta=json_decode(file_get_contents($meta_path),true);
check_it(isset($original_meta['metadata_hmac']) && strlen($original_meta['metadata_hmac'])===64,'stores authenticated metadata HMAC');
$tampered_meta=$original_meta; $tampered_meta['owner_id']=18;
file_put_contents($meta_path,json_encode($tampered_meta));
check_it(is_wp_error($s->resolve($a['artifact_id'],18)),'rejects metadata tampering even when attacker changes owner');
file_put_contents($meta_path,json_encode($original_meta));

check_it(is_wp_error($s->resolve($a['artifact_id'],18)),'rejects another owner');
file_put_contents($r['path'],'tampered'); check_it(is_wp_error($s->resolve($a['artifact_id'],17)),'detects checksum tampering');
$leaky=new \UniversalElementorSuite\Packaging\Private_Artifact_Storage($web.'/leaky');
$b=$leaky->store($source,'bad.zip',17); check_it(empty($b['success']),'fails closed inside webroot');
function rm_tree($d){if(!is_dir($d))return;foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST) as $i){$i->isDir()&&!$i->isLink()?rmdir($i->getPathname()):unlink($i->getPathname());}rmdir($d);}
unset($_SERVER['DOCUMENT_ROOT']);
$unconfigured=new \UniversalElementorSuite\Packaging\Private_Artifact_Storage($root.'/must-not-be-created');
check_it(is_wp_error($unconfigured->create_staging_file()),'fails closed when document root is unverifiable');
check_it(!file_exists($root.'/must-not-be-created'),'does not create storage when document root is unverifiable');
rm_tree($root); echo "Private artifact storage tests passed.\n";
