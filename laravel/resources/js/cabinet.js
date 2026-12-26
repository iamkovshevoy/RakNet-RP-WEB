// The start of every page of the cabinet. The theme, public/template/cabinet/js/app.js, runs after it and needs these libraries.
// Every file of the folder "cabinet" looks for its own elements and does nothing on other pages.
import './jquery.js';
import 'bootstrap';
import { startAjax } from './ajax.js';
import './keypad.js';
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
