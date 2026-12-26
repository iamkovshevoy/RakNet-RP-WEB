// Tables of the panel, see components/data-table. Narrow screens hide the last columns under a plus.
import DataTable, { language } from '../shared/tables.js';
import 'datatables.net-responsive-bs';
import 'datatables.net-buttons-bs';
import 'datatables.net-buttons/js/buttons.print.mjs';

document.querySelectorAll(".dataTables-example").forEach((table) => new DataTable(table, {
	responsive: true,
	layout: {
		topStart: "pageLength",
		topEnd: ["search", {buttons: [{extend: "print", text: "Печать", titleAttr: "Открыть таблицу для печати", className: "btn-white btn-sm"}]}],
		bottomStart: "info",
		bottomEnd: "paging",
	},
	language: {...language, lengthMenu: "Показывать по _MENU_ строк", search: "Поиск:"},
}));
