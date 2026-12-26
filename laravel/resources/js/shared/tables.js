// Tables with the search, the order and pages. What both sites have in common, see cabinet/tables.js and panel/tables.js.
import './jquery.js';
import DataTable from 'datatables.net-bs5';

// The themes know the names of the previous version, so the parts of a table keep both the new names and the old ones
const classes = DataTable.ext.classes;
classes.container += " dataTables_wrapper";
classes.search.container += " dataTables_filter";
classes.length.container += " dataTables_length";
classes.info.container += " dataTables_info";
classes.paging.container += " dataTables_paginate";
classes.empty.row += " dataTables_empty";

// Numbers and dates stand as the rest of the table, not at the right edge
for(const type of Object.keys(DataTable.ext.type.className)) DataTable.ext.type.className[type] = "";

// The same for all tables: the order of the server, and pages without the buttons "first" and "last"
Object.assign(DataTable.defaults, {order: [], pagingType: "simple_numbers"});

/** Texts of a table. The rest is up to the site. */
export const language = {
	info: "Строки с _START_ по _END_ из _TOTAL_",
	infoEmpty: "Строк нет",
	infoFiltered: "(всего _MAX_)",
	emptyTable: "Записей нет",
	zeroRecords: "Ничего не найдено",
	paginate: {previous: "Назад", next: "Вперёд"},
};

export default DataTable;
