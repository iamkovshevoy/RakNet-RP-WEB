// The VK group on the main page, in the colours of the chosen theme
import $ from '../shared/jquery.js';

const box = document.getElementById("vk_box");

function showGroup()
{
	const dark = document.documentElement.classList.contains("dark-theme");
	box.innerHTML = '<div id="vk_groups"></div>';
	VK.Widgets.Group("vk_groups", {mode: 0, width: "auto", height: 300, color1: dark ? "232C35" : "FFFFFF", color2: dark ? "C9D1D9" : "4E4747", color3: "96BF48"}, Number(box.dataset.group));
}

if(box) $.ajax({url: "https://vk.com/js/api/openapi.js", dataType: "script", cache: true}).done(function()
{
	showGroup();
	document.addEventListener("themechange", showGroup);
});
