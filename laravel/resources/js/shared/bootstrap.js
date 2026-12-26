// The parts of Bootstrap that the pages use. They work by themselves by the attributes data-bs-...
import 'bootstrap/js/dist/carousel';
import 'bootstrap/js/dist/tab';
import Modal from 'bootstrap/js/dist/modal';

/** Opens a window from a script */
export function openWindow(element)
{
	Modal.getOrCreateInstance(element).show();
}
