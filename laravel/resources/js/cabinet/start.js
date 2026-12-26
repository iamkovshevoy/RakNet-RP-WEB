// The video is loaded when its window opens and stops when the window closes
const help = document.getElementById("video1");
const video = document.getElementById("guide-video");

help?.addEventListener("show.bs.modal", () => { video.src = video.dataset.src; });
help?.addEventListener("hidden.bs.modal", () => video.removeAttribute("src"));
