// Tables of the cabinet: those with the class "data-table", see components/cabinet/table
import $ from '../shared/jquery.js';
import DataTable, { language } from '../shared/tables.js';

// The sizes of the theme: usual fields and small buttons of the pages
DataTable.ext.classes.search.input = DataTable.ext.classes.length.select = "form-control";
DataTable.ext.renderer.pagingContainer.bootstrap = (settings, buttons) => $("<ul>").addClass("pagination pagination-sm").append(buttons);

document.querySelectorAll(".data-table").forEach((table) => new DataTable(table, {
	// The bars above and below the table, as the theme draws them: f search, l rows on a page, t table, i info, p pages
	dom: "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>t<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",
	pageLength: 30,
	lengthMenu: [30, 60, 100],
	language: {
		...language,
		lengthMenu: "_MENU_",
		// The space at the end keeps the field inside of the label, next to the picture
		search: '<span class="input-group-addon"><i class="glyphicon glyphicon-search"></i></span>_INPUT_ ',
	},
}));

// The theme takes every <nav> for its main menu, so the pages of the tables stand in a <div>
$(".dt-paging > nav").replaceWith(function() { return $('<div role="navigation" aria-label="Страницы таблицы">').append(this.childNodes); });
