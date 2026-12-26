// All scripts of the panel in one file. The order matters: jQuery and Bootstrap come first.
// The library of the tables is big, so panel/tables.js is loaded only by the pages with a table, see components/data-table.
// Every file looks for its own elements and does nothing on other pages.
import './shared/jquery.js';
import './shared/bootstrap.js';
import { startAjax } from './shared/ajax.js';
import './shared/keypad.js';
import './panel/menu.js';
import './panel/modal.js';
import './panel/search.js';
import './panel/biography.js';

startAjax((status) => status === 403 || status === 419 ? "Вход устарел. Обновите страницу." : "Произошла ошибка при обработке запроса");
