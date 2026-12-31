<?php
declare(strict_types=1);
$root=dirname(__DIR__);$checks=0;$fail=0;
$assert=static function(bool $v,string $n)use(&$checks,&$fail):void{$checks++;if(!$v){$fail++;echo "FAIL {$n}\n";}};
$workspace=file_get_contents($root.'/api/workspace.php');$auth=file_get_contents($root.'/api/auth.php');$notify=file_get_contents($root.'/api/notifications.php');$profile=file_get_contents($root.'/profile.php');$js=file_get_contents($root.'/assets/js/profile.js');$migration=glob($root.'/database/migrations/*.sql');
$assert(str_contains($workspace,"UPDATE users SET email=:email")&&str_contains($workspace,"INSERT INTO user_profiles(user_id,display_name"),'profile updates account and profile fields');
$assert(str_contains($workspace,"SELECT id FROM users WHERE email=:email AND id<>:uid"),'email uniqueness checked for current account');
$assert(str_contains($auth,"password_verify(\$current,\$hash)")&&str_contains($auth,"password_hash(\$next,PASSWORD_DEFAULT)")&&str_contains($auth,'session_version=session_version+1'),'password verifies current, hashes new and invalidates sessions');
$assert(str_contains($workspace,'INSERT IGNORE INTO saved_destinations')&&str_contains($workspace,'WHERE user_id=:uid AND destination_id=:did'),'saved destinations are user scoped and duplicate safe');
$assert(str_contains($workspace,'WHERE id=:id AND user_id=:uid')&&str_contains($workspace,"'update_trip','delete_trip'"),'trip operations enforce ownership');
$assert(str_contains($notify,'WHERE id=:id AND user_id=:uid')&&str_contains($notify,'mark_all_read'),'notification actions are scoped to logged-in user');
$assert(str_contains($workspace,'tg_require_csrf()')&&str_contains($auth,'tg_require_csrf()')&&str_contains($notify,'tg_require_csrf()'),'state-changing APIs enforce CSRF');
$assert(str_contains($workspace,"'travel_types','travel_interests','accessibility'"),'preferences include travel types interests and accessibility');
$assert(str_contains($profile,'pf-profile')&&str_contains($js,'api/workspace.php'),'profile UI wired to workspace API');
$assert(!is_file($root.'/database/migrations/013_phase4_user_workspace.sql'),'no unnecessary Phase 4 migration added');
$topbar=file_get_contents($root.'/includes/app-topbar.php');
$assert(str_contains($topbar, "??") && str_contains($topbar, 'array_key_last'), 'breadcrumb renderer handles optional associative/indexed fields');
echo "Phase 4 static: ".($checks-$fail)." passed, {$fail} failed\n";exit($fail?1:0);
