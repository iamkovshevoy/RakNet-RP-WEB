// Tables of the panel, see components/data-table. Narrow screens hide the last columns under a plus.
import DataTable, { language } from '../shared/tables.js';
import 'datatables.net-responsive-bs5';
import 'datatables.net-buttons-bs5';
import 'datatables.net-buttons/js/buttons.print.mjs';

// Own names for the parts around a table: the styles are in css/panel/tables.css
Object.assign(DataTable.ext.classes.layout, {row: "dt-layout-row", cell: "dt-layout-cell", tableCell: "", start: "dt-layout-start", end: "dt-layout-end", full: "dt-layout-full"});
DataTable.ext.classes.search.input = DataTable.ext.classes.length.select = "form-control";

document.querySelectorAll(".dataTables-example").forEach((table) => new DataTable(table, {
	responsive: true,
	layout: {
		topStart: "pageLength",
		topEnd: ["search", {buttons: [{extend: "print", text: "Печать", titleAttr: "Открыть таблицу для печати", className: "btn-light btn-sm"}]}],
		bottomStart: "info",
		bottomEnd: "paging",
	},
	language: {...language, lengthMenu: "Показывать по _MENU_ строк", search: "Поиск:"},
}));
