<?php
class Auction
{
	static public function auto()
	{
		global $ipbMemberLoginApi, $db, $url;
		require('config/vehicle.php');
		$query = $db->rawQuery("SELECT `a`.`ID`, `a`.`Model`, `a`.`Probeg`, `a`.`vDate`, `a`.`auc_member_id`, `a`.`auc_price`, `a`.`auc_start`, `o`.`name` AS `owner`, `b`.`name` AS `bidder`
			FROM `veh_auction` `a` LEFT JOIN `members` `o` ON `o`.`member_id` = `a`.`Owned` LEFT JOIN `members` `b` ON `b`.`member_id` = `a`.`auc_member_id`");
		$table = "";
		$i = 0;
		foreach($query as $key => $value)
		{
			if($value['auc_member_id'] == 0)
			{
				$member = "Ставок небыло";
			}
			else
			{
				$member = $value['bidder'] . " - " . number_format($value['auc_price']) . "<font color=\"green\">$</font> ";
			}
			$date = $value['vDate'];
			$i++;
			$table .= "<tr>
							<td>
								{$i}
							</td>
							<td>
								{$vehiclename[$value['Model']]}
							</td>
							<td>
								{$vehicletype[$value['Model']]}
							</td>
							<td>
								" . floor($value['Probeg']) . " км.
							</td>
							<td>
								" . date("Y", $date) . " г.
							</td>
							<td>
								{$value['owner']}
							</td>
							<td>
								" . number_format($value['auc_start']) . "<font color=\"green\">$</font> 
							</td>
							<td>
								{$member}
							</td>
							<td>
								<input name=\"radio\" type=\"radio\" value=\"{$value['ID']}\" id=\"radio\">
							</td>
						</tr>";
		}
		return $table;
	}
}