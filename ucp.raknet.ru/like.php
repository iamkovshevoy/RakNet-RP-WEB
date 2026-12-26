<?php
require(__DIR__ . "/system/action.php");

function likeBiography($member)
{
	global $db;
	$id = (int)Input::post("pp_member_id");
	if(!$db->rawQuery("SELECT `pp_member_id` FROM `profile_portal` WHERE `pp_member_id` = ? AND `pp_about_me` > '' AND `pp_moderators_confirm` = 0", array($id))) return "";

	$db->rawQuery("INSERT IGNORE INTO `likes` (`pp_member_id`, `member_id`) VALUES (?, ?)", array($id, $member['member_id']));
	if($db->count < 1) return "<button type=\"button\" class=\"btn btn-danger\">Вы уже ставили отметку мне нравится</button>";
	$stats = $db->rawQuery("SELECT COUNT(*) AS `total` FROM `likes` WHERE `pp_member_id` = ?", array($id));
	return "<button type=\"button\" class=\"btn btn-primary\">Мне нравится {$stats[0]['total']} <i class=\"fa fa-thumbs-up\"></i></button>";
}

echo likeBiography($member);
