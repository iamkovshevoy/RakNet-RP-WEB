{{-- HTML of a player: scripts and forms do not work in the frame, but the page can read its height --}}
<iframe class="biography" sandbox="allow-same-origin allow-popups" title="Биография" srcdoc="{{ '<base target="_blank">'.$text }}"></iframe>
