// Buttons with digits write the security code into the field, see partials/keypad and admin/codes
const LENGTH = 10;

document.addEventListener("click", function(event)
{
	const button = event.target.closest("[data-digit], #erase"), code = document.getElementById("code");
	if(!button || !code) return;
	code.value = button.id === "erase" ? code.value.slice(0, -1) : (code.value + button.dataset.digit).substring(0, LENGTH);
});
