// All scripts of the panel in one file. The order matters: jQuery and Bootstrap come first.
// Every file looks for its own elements and does nothing on other pages.
import './shared/jquery.js';
import './shared/bootstrap.js';
import { startAjax } from './shared/ajax.js';
import './shared/keypad.js';
import './panel/menu.js';
import './panel/modal.js';
import './panel/tables.js';
import './panel/search.js';
import './panel/biography.js';

startAjax((status) => status === 403 || status === 419 ? "Вход устарел. Обновите страницу." : "Произошла ошибка при обработке запроса");
