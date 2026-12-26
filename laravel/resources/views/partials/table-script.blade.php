<script src="{{ asset('template/raknet/js/plugins/dataTables/jquery.dataTables.js') }}"></script>
<script src="{{ asset('template/raknet/js/plugins/dataTables/dataTables.bootstrap.js') }}"></script>
<script src="{{ asset('template/raknet/js/plugins/dataTables/dataTables.responsive.js') }}"></script>
<script src="{{ asset('template/raknet/js/plugins/dataTables/dataTables.tableTools.min.js') }}"></script>
<script>
	$(document).ready(function() {
		$('.dataTables-example').dataTable({
			responsive: true,
			// The order of the server: new bans are the first
			order: [],
			dom: 'T<"clear">lfrtip',
			tableTools: {
				aButtons: [{
					sExtends: 'print',
					sButtonText: 'Печать',
					sToolTip: 'Показать таблицу для печати',
					sInfo: '<h6>Печать</h6><p>Распечатайте страницу через браузер. Чтобы вернуться, нажмите Esc.</p>'
				}]
			},
			language: {
				lengthMenu: 'Показывать по _MENU_ строк',
				search: 'Поиск:',
				info: 'Строки с _START_ по _END_ из _TOTAL_',
				infoEmpty: 'Строк нет',
				infoFiltered: '(всего _MAX_)',
				emptyTable: 'Записей нет',
				zeroRecords: 'Ничего не найдено',
				paginate: {first: 'Первая', previous: 'Назад', next: 'Вперёд', last: 'Последняя'}
			}
		});
	});
</script>
