<?php
// Decision about a biography: 0 - approved, 2 - declined, 3 - returned for a change
require(__DIR__ . "/system/action.php");
action_section("bio");

function reviewBiography($member)
{
	global $db;
	$id = (int)Input::post("member_id");
	$value = Input::post((string)$id);
	$reason = trim(Input::post("reason"));
	if(!in_array($value, array("0", "2", "3"), true)) return "Выберите действие";
	if($value != "0" && $reason == "") return "Вы не заполнили поле причины отклонения";
	if(mb_strlen($reason, "UTF-8") > 255) return "Причина слишком длинная";

	// Only a new biography: the decision of another administrator is not changed
	$db->where("pp_member_id", $id);
	$db->where("pp_moderators_confirm", 1);
	$db->update("profile_portal", array(
		"pp_moderators_confirm" => (int)$value,
		"pp_moderators_id" => $member['member_id'],
		"pp_mod_reason" => $value == "0" ? "" : $reason,
		"pp_check_reason" => $value == "0" ? 0 : 1
	));
	if($db->count < 1) return "Эту биографию уже проверили";

	$results = array("0" => "Заявка одобрена", "2" => "Заявка отклонена", "3" => "Пользователю отправлено уведомление на изменение биографии");
	AdminAuth::log($member, "panel_bio", $member['name'] . ": биография аккаунта № {$id}. " . $results[$value] . ($value == "0" ? "" : ". Причина: " . $reason));
	return $results[$value];
}

echo reviewBiography($member);
