<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
$method=strtoupper($_SERVER['REQUEST_METHOD']??'GET');
if($method==='GET'){
 $adminMode=isset($_GET['admin'])&&$_GET['admin']==='1';if($adminMode)tg_require_admin();
 $sql='SELECT id,slug,name,description,status,created_at,updated_at FROM destination_categories'.($adminMode?'':' WHERE status=\'active\'').' ORDER BY name';
 api_success(['categories'=>db()->query($sql)->fetchAll()]);
}
tg_require_admin();tg_method('POST','PATCH');tg_require_csrf();$data=tg_json_input();
if($method==='PATCH'&&isset($data['status'])&&!isset($data['name'])){
 $id=filter_var($data['id']??null,FILTER_VALIDATE_INT);if(!$id||!in_array($data['status'],['active','inactive'],true))api_error('invalid_category','Valid category ID and status are required.',422);
 $q=db()->prepare('UPDATE destination_categories SET status=:status WHERE id=:id');$q->execute([':status'=>$data['status'],':id'=>$id]);if(!$q->rowCount()){$x=db()->prepare('SELECT id FROM destination_categories WHERE id=:id');$x->execute([':id'=>$id]);if(!$x->fetchColumn())api_error('not_found','Category not found.',404);}
 tg_audit('category.status','destination_category',(int)$id,'Category status changed');api_success(['updated'=>true]);
}
$name=validate_string($data['name']??null,'Category name',2,120,true);$slug=validate_string($data['slug']??null,'Category slug',2,100,true);
if(!$name['valid']||!$slug['valid']||preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug['value'])!==1)api_error('validation_failed','Valid category name and slug are required.',422);
$description=validate_string($data['description']??'','Description',0,500,false);if(!$description['valid'])api_error('validation_failed',$description['error']['message'],422);
$dup=db()->prepare('SELECT id FROM destination_categories WHERE (slug=:slug OR name=:name) AND id<>:id LIMIT 1');$dup->execute([':slug'=>$slug['value'],':name'=>$name['value'],':id'=>isset($data['id'])?(int)$data['id']:0]);if($dup->fetchColumn())api_error('duplicate_category','A category with that name or slug already exists.',409);
if($method==='POST'){$q=db()->prepare("INSERT INTO destination_categories(slug,name,description,status) VALUES(:slug,:name,:description,'active')");$q->execute([':slug'=>$slug['value'],':name'=>$name['value'],':description'=>$description['value']]);$id=(int)db()->lastInsertId();tg_audit('category.create','destination_category',$id,'Category created');api_success(['id'=>$id],201);}
$id=filter_var($data['id']??null,FILTER_VALIDATE_INT);if(!$id)api_error('invalid_id','Category ID is required.',422);
$q=db()->prepare('UPDATE destination_categories SET slug=:slug,name=:name,description=:description WHERE id=:id');$q->execute([':slug'=>$slug['value'],':name'=>$name['value'],':description'=>$description['value'],':id'=>$id]);if(!$q->rowCount()){$x=db()->prepare('SELECT id FROM destination_categories WHERE id=:id');$x->execute([':id'=>$id]);if(!$x->fetchColumn())api_error('not_found','Category not found.',404);}tg_audit('category.update','destination_category',(int)$id,'Category updated');api_success(['updated'=>true]);
