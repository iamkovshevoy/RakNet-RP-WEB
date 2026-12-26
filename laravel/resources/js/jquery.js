// The scripts of the themes and Bootstrap look for jQuery in the global scope.
// This is a file of its own because imports run in their order: it has to be the first one.
import $ from 'jquery';

window.$ = window.jQuery = $;

export default $;
