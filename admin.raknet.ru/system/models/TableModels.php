<?php
if(!defined('RUCP')) die("Hacking attempt!");

// Tables of the panel with the search and the pages
class Table
{
	static public function style()
	{
		return "
    <link href=\"" . template . "css/plugins/dataTables/dataTables.bootstrap.css\" rel=\"stylesheet\">
    <link href=\"" . template . "css/plugins/dataTables/dataTables.responsive.css\" rel=\"stylesheet\">
    <link href=\"" . template . "css/plugins/dataTables/dataTables.tableTools.min.css\" rel=\"stylesheet\">
	<style>
		body.DTTT_Print {
			background: #fff;
		}
		.DTTT_Print #page-wrapper {
			margin: 0;
			background:#fff;
		}
		button.DTTT_button, div.DTTT_button, a.DTTT_button {
			border: 1px solid #e7eaec;
			background: #fff;
			color: #676a6c;
			box-shadow: none;
			padding: 6px 8px;
		}
		button.DTTT_button:hover, div.DTTT_button:hover, a.DTTT_button:hover {
			border: 1px solid #d2d2d2;
			background: #fff;
			color: #676a6c;
			box-shadow: none;
			padding: 6px 8px;
		}
		.dataTables_filter label {
			margin-right: 5px;

		}
	</style>";
	}

	static public function script()
	{
		return "
    <script src=\"" . template . "js/plugins/dataTables/jquery.dataTables.js\"></script>
    <script src=\"" . template . "js/plugins/dataTables/dataTables.bootstrap.js\"></script>
    <script src=\"" . template . "js/plugins/dataTables/dataTables.responsive.js\"></script>
    <script src=\"" . template . "js/plugins/dataTables/dataTables.tableTools.min.js\"></script>
    <script>
        $(document).ready(function() {
            $('.dataTables-example').dataTable({
                responsive: true,
                \"dom\": 'T<\"clear\">lfrtip',
                \"tableTools\": {
                    \"sSwfPath\": \"" . template . "js/plugins/dataTables/swf/copy_csv_xls_pdf.swf\"
                }
            });
        });
    </script>";
	}

	static public function show($titles, $rows)
	{
		$head = "";
		foreach($titles as $title) $head .= "<th>{$title}</th>";
		return "<table class=\"table table-striped table-bordered table-hover dataTables-example\">
					<thead><tr>{$head}</tr></thead>
					<tbody>{$rows}</tbody>
				</table>";
	}

	static public function box($text)
	{
		return "<div class=\"col-lg-12\">
					<div class=\"ibox float-e-margins\">
						<div class=\"ibox-content table-responsive\">
							{$text}
						</div>
					</div>
				</div>";
	}
}
