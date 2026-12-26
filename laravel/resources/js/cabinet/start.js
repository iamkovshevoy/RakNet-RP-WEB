// The video is loaded when its window opens and stops when the window closes
import $ from '../shared/jquery.js';

const video = $("#guide-video");

$("#video1").on("show.bs.modal", () => video.attr("src", video.data("src"))).on("hidden.bs.modal", () => video.removeAttr("src"));
