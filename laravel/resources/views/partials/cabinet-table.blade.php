@php($assets = asset('template/cabinet/js'))
<script src="{{ $assets }}/jquery.dataTables.min.js"></script>
<script src="{{ $assets }}/dataTables.bootstrap.min.js"></script>
<script src="{{ $assets }}/datatables.responsive.min.js"></script>
<script>
	$(".data-table").each(function()
	{
		var table = $(this), helper;
		table.dataTable({
			sDom: "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>t<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",
			autoWidth: true,
			// The order of the server
			order: [],
			language: {
				lengthMenu: "_MENU_",
				search: '<span class="input-group-addon"><i class="glyphicon glyphicon-search"></i></span>',
				info: "Строки с _START_ по _END_ из _TOTAL_",
				infoEmpty: "Строк нет",
				infoFiltered: "(всего _MAX_)",
				emptyTable: "Записей нет",
				zeroRecords: "Ничего не найдено",
				paginate: {first: "Первая", previous: "Назад", next: "Вперёд", last: "Последняя"}
			},
			preDrawCallback: function() { helper = helper || new ResponsiveDatatablesHelper(table, {tablet: 1024, phone: 480}); },
			rowCallback: function(row) { helper.createExpandIcon(row); },
			drawCallback: function() { helper.respond(); }
		});
	});
</script>
