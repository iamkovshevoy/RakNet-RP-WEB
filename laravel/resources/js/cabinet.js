// All scripts of the cabinet in one file. The order matters: jQuery and Bootstrap come first.
// The library of the tables is big, so cabinet/tables.js is loaded only by the pages with a table, see components/cabinet/table.
// Every file looks for its own elements and does nothing on other pages.
import './shared/theme.js';
import './shared/jquery.js';
import './shared/bootstrap.js';
import { startAjax } from './shared/ajax.js';
import './shared/keypad.js';
import './cabinet/menu.js';
import './cabinet/forms.js';
import './cabinet/auction.js';
import './cabinet/biography.js';
import './cabinet/friends.js';
import './cabinet/home.js';
import './cabinet/pay.js';
import './cabinet/shop.js';
import './cabinet/start.js';

startAjax(function(status)
{
	if(status === 403 || status === 419) return "Страница устарела. Обновите её и повторите.";
	if(status >= 500) return "Произошла ошибка. Попробуйте позже.";
});
