<?php
if(!defined("RUCP"))
{
	die("Hacking attempt!");
}
define("GAME_SERVER", "5.254.105.217:7777"); // Адрес игрового сервера
define("CLIENT_LINK", "https://www.open.mp/"); // Клиент для игры по сети
define("GTA_LINK", ""); // Где взять GTA San Andreas. Пусто - кнопки не будет
define("LOCALIZER_LINK", ""); // Русификатор SanLtd. Пусто - кнопки не будет
define("GUIDE_VIDEO", "hjqjXSGCLho"); // Код ролика на YouTube

$img = "{$url}/" . template . "img/help";
$join = "<a href=\"samp://" . GAME_SERVER . "\" class=\"btn btn-success\">Играть</a>";

function start_link($link)
{
	return $link == "" ? "" : "<a href=\"" . htmlspecialchars($link, ENT_QUOTES, "UTF-8") . "\" target=\"_blank\" rel=\"noopener\" class=\"btn btn-primary\">Скачать</a>";
}

// Картинка на странице, заголовок окна, текст окна, кнопка окна
$steps = array(
	array("sa1.png", "Установка GTA", "<p>Для начала игры вам потребуется Grand Theft Auto: San Andreas версии 1.0 для компьютера.</p>", start_link(GTA_LINK)),
	array("samp1.png", "Установка SA:MP", "<p class=\"text-center\"><img src=\"{$img}/samp_logo.png\" alt=\"SA:MP\" style=\"max-width: 100%;\"></p>
		<p>Чтобы играть по сети, нужен клиент SA:MP. Скачайте лаунчер open.mp и укажите в нём папку с установленной игрой.</p>", start_link(CLIENT_LINK)),
	array("sanltd1.png", "Установка русификатора", "<p class=\"text-center\"><img src=\"{$img}/sanltd.png\" alt=\"SanLtd Team\" style=\"max-width: 100%;\"></p>
		<p>Скачайте и установите русификатор от SanLtd Team в папку с установленной игрой.</p>", start_link(LOCALIZER_LINK)),
	array("set1.png", "Запуск и настройка", "<ol>
			<li>Запустите лаунчер.</li>
			<li>Укажите желаемый ник в виде Имя_Фамилия, например Eugene_Kovalsky.</li>
			<li>Добавьте сервер по адресу <a href=\"samp://" . GAME_SERVER . "\">" . GAME_SERVER . "</a>.</li>
			<li>Выберите его в списке и подключитесь.</li>
			<li>Зарегистрируйтесь в игре. С этим же ником и паролем вы сможете войти в личный кабинет и на форум.</li>
		</ol>", $join),
	array("video1.png", "Видеоинструкция по началу игры", "<div class=\"embed-responsive embed-responsive-16by9\" style=\"position: relative; height: 0; padding-bottom: 56.25%;\">
			<iframe id=\"guide-video\" data-src=\"https://www.youtube-nocookie.com/embed/" . GUIDE_VIDEO . "\" style=\"position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 0;\" title=\"Видеоинструкция\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>
		</div>", $join),
);

$cards = "";
$windows = "";
foreach($steps as $i => $step)
{
	list($picture, $name, $text, $button) = $step;
	$width = $picture == "video1.png" ? "col-xs-12" : "col-xs-12 col-sm-6";
	$size = $picture == "video1.png" ? " modal-lg" : "";
	$cards .= "<div class=\"{$width}\">
					<a href=\"#start{$i}\" data-toggle=\"modal\" class=\"thumbnail\"><img src=\"{$img}/{$picture}\" width=\"100%\" alt=\"{$name}\"></a>
				</div>";
	$windows .= "<div class=\"modal fade\" id=\"start{$i}\" tabindex=\"-1\" role=\"dialog\" aria-labelledby=\"start{$i}-title\" aria-hidden=\"true\">
					<div class=\"modal-dialog{$size}\">
						<div class=\"modal-content\">
							<div class=\"modal-header\">
								<button type=\"button\" class=\"close\" data-dismiss=\"modal\" aria-label=\"Закрыть\">&times;</button>
								<h4 class=\"modal-title\" id=\"start{$i}-title\">{$name}</h4>
							</div>
							<div class=\"modal-body\">{$text}</div>
							<div class=\"modal-footer\">
								{$button}
								<button type=\"button\" class=\"btn btn-default\" data-dismiss=\"modal\">Закрыть</button>
							</div>
						</div>
					</div>
				</div>";
}

$style->content("{title}", "Начать игру");
$style->content("{content}", "<div class=\"row\">{$cards}</div>{$windows}");
// The video is loaded when its window opens and stops when the window closes
$style->content("{script}", "<script type=\"text/javascript\">
		$('#guide-video').closest('.modal').on('show.bs.modal', function()
		{
			$('#guide-video').attr('src', $('#guide-video').data('src'));
		}).on('hidden.bs.modal', function()
		{
			$('#guide-video').removeAttr('src');
		});
		</script>");
