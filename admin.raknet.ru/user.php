<?php
// Search of players: by a part of the nick, by the number, or by parts of both
require(__DIR__ . "/system/action.php");
action_section("user");

$userid = trim(Input::post("userid"));
$name = trim(Input::post("name"));
$select = "SELECT `name`, `member_id`, `Level` FROM `members` WHERE ";
if($userid != "" && $name == "") $query = $db->rawQuery($select . "`member_id` = ? LIMIT 1", array((int)$userid));
elseif($name != "") $query = $db->rawQuery($select . "`members_l_username` LIKE ? AND `member_id` LIKE ? ORDER BY `name` LIMIT 300", array(Input::mask(strtolower($name)), Input::mask($userid)));
else $query = array();

foreach($query as $value)
{
	echo "<tr>
			<td>
				<a href=\"/user/view/{$value['member_id']}\" target=\"_blank\">" . Input::html($value['name']) . "</a>
			</td>
			<td>
				{$value['member_id']}
			</td>
			<td>
				{$value['Level']}
			</td>
		</tr>";
}
