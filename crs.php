<?php
/**
 * monadel_fetch.php
 *
 * PHP version of your Python script.
 * Requires: PHP with cURL + DOM enabled.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// =======================================
// CONFIG (site)
// =======================================
$BASE_URL       = "https://learnwithmonadel.com";
$LOGIN_URL      = $BASE_URL . "/license-server/public/login";
$VIDEO_URL_TMPL = $BASE_URL . "/license-server/public/video/%d";

$EMAIL     = "user5604@monadel.com";   // <-- your email
$PASSWORD  = "580051214";              // <-- your pass
$DEVICE_ID = "69076e6dd7f3e";

$MAX_VIDEO_ID = 200; // scan /video/1 .. /video/200

// output files
$OUT_TXT           = __DIR__ . "/videos_fresh.txt";
$OUT_M3U           = __DIR__ . "/videos_fresh.m3u";
$OUT_HTML_DESKTOP  = __DIR__ . "/videos_player.html";
$OUT_HTML_MOBILE   = __DIR__ . "/videos_player_mobile.html";

// hint for VdoCipher domain check
$PUBLIC_DOMAIN_HINT = "https://learnwithmonadel.com/monadel/videos_player.html";

// =======================================
// TELEGRAM CONFIG
// =======================================
$TELEGRAM_ENABLED               = true;
$TELEGRAM_BOT_TOKEN             = "8542796391:AAEK_r0dex-gXUSB1LEov7JsmxKMFrwOJd4";
$TELEGRAM_CHAT_ID               = "8378011994";
$TELEGRAM_API_URL               = "https://api.telegram.org/bot{$TELEGRAM_BOT_TOKEN}/sendMessage";
$TELEGRAM_SEND_ONLY_IF_NOT_EMPTY = true;

// =======================================
// FIXED TITLES
// =======================================
$TITLE_MAP = [
    1  => "مدخل إلى التسويق بالعمولة: كل ما تحتاج معرفته",
    2  => "ما هو الـ CPA؟ شرح بسيط للمبتدئين",
    3  => "تعلم التسويق الإلكتروني عبر البريد: الجزء النظري",
    4  => "كيفية التسجيل والقبول على منصة Ogads خطوة بخطوة",
    5  => "كيفية الحصول على نيتش مربح",
    6  => "إنشاء مدونة احترافية لتحقيق أرباح من الأفلييت ماركتينغ",
    7  => "طريقة إنشاء Content Locker وصفحة هبوط عالية التحويل",
    8  => "تثبيت تطبيق لإرسال البريد الإلكتروني",
    9  => "إعداد اسم النطاق والبريد الإلكتروني على Namecheap",
    10 => "شرح تثبيت وتهيئة PowerMTA 5.0",
    11 => "كيفية استخدام Private Mirror في نطاق CPA / OGAds",
    12 => "كيفية ربط PowerMTA مع تطبيق الإرسال",
    13 => "تصميم فيديو احترافي متوافق مع عروض CPA",
    14 => "إعداد بروكسي على الحاسوب",
    15 => "أفضل طرق جلب الترافيك المستهدف لعروض CPA",
    16 => "إعداد بروكسي على الحاسوب",
    17 => "استراتيجيات فعالة لجلب الترافيك لتسويق المنتجات",
    18 => "طريقة رفع صفحة الهبوط مجاناً بدون استضافة مدفوعة",
    19 => "إعداد بروكسي على الهاتف",
    20 => "إعداد بروكسي على الهاتف",
    21 => "تصميم فيديو احترافي متوافق مع TikTok وكيفية الحصول على ترافيك ضخم",
    22 => "حلول فعّالة لمشكلة ضعف المشاهدات في YouTube Shorts",
    23 => "طريقة إعادة توجيه صفحة الهبوط لتجنب حظرها على TikTok",
    24 => "شرح إستراتيجية الإحماء IP",
    25 => "استخراج الإيميلات المستهدفة",
    26 => "إنشاء صفحة هبوط لجمع الإيميلات المستهدفة",
    27 => "إنشاء رسالة بريد إلكتروني احترافية",
    28 => "حل مشاكل Bitvise والتطبيق الإرسال",
    31 => "شروط تفعيل ptr record على KAMATERA",
];

$GENERIC_WORDS = [
    "learn with monadel",
    "learnwithmonadel",
    "cours -",
    "cours –",
    "cours —",
    "cours",
    "course -",
];

// cookie jar
$COOKIE_FILE = __DIR__ . "/monadel_cookies.txt";

// =======================================
// cURL helper
// =======================================
function curl_session_base($cookieFile)
{
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_COOKIEJAR      => $cookieFile,
        CURLOPT_COOKIEFILE     => $cookieFile,
        CURLOPT_USERAGENT      => "Mozilla/5.0 (Windows NT 10.0; Win64; x64)",
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_HEADER         => false,
    ]);
    return $ch;
}

function curl_get($ch, $url, $headers = [])
{
    curl_setopt($ch, CURLOPT_HTTPGET, true);
    curl_setopt($ch, CURLOPT_URL, $url);
    if (!empty($headers)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    } else {
        curl_setopt($ch, CURLOPT_HTTPHEADER, []);
    }
    $out = curl_exec($ch);
    if ($out === false) {
        throw new Exception("cURL GET error: " . curl_error($ch));
    }
    return $out;
}

function curl_post($ch, $url, $fields, $headers = [])
{
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
    if (!empty($headers)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    } else {
        curl_setopt($ch, CURLOPT_HTTPHEADER, []);
    }
    $out = curl_exec($ch);
    if ($out === false) {
        throw new Exception("cURL POST error: " . curl_error($ch));
    }
    return $out;
}

function is_generic_title_php($txt, $GENERIC_WORDS)
{
    if (!$txt) return true;
    $low = strtolower(trim($txt));
    if (strlen($low) < 4) return true;
    foreach ($GENERIC_WORDS as $g) {
        if (strpos($low, $g) !== false) {
            return true;
        }
    }
    return false;
}

function get_csrf_from_login_page($ch, $LOGIN_URL)
{
    $html = curl_get($ch, $LOGIN_URL);
    if (preg_match('/name="_token"\s+value="([^"]+)"/i', $html, $m)) {
        return $m[1];
    }
    throw new Exception("cannot find CSRF token on login page");
}

function login_monadel($ch, $LOGIN_URL, $BASE_URL, $EMAIL, $PASSWORD, $DEVICE_ID)
{
    echo "[+] login ...\n";
    $csrf = get_csrf_from_login_page($ch, $LOGIN_URL);

    $data = [
        "_token"   => $csrf,
        "email"    => $EMAIL,
        "password" => $PASSWORD,
        "remember" => "on",
    ];
    if (!empty($DEVICE_ID)) {
        $data["device_id"] = $DEVICE_ID;
    }

    $headers = [
        "Origin: {$BASE_URL}",
        "Referer: {$LOGIN_URL}",
    ];

    $resp = curl_post($ch, $LOGIN_URL, $data, $headers);

    $info = curl_getinfo($ch);
    $finalUrl = $info['url'] ?? '';
    if (strpos($finalUrl, "public/login") !== false) {
        throw new Exception("login failed – check EMAIL/PASSWORD/DEVICE_ID");
    }
    echo "[+] logged in ✅\n";
}

function extract_video_info($html, $GENERIC_WORDS)
{
    $candidates = [];

    $dom = new DOMDocument();
    @$dom->loadHTML($html);
    $xpath = new DOMXPath($dom);

    $titleNodes = $dom->getElementsByTagName("title");
    if ($titleNodes->length > 0) {
        $candidates[] = trim($titleNodes->item(0)->textContent);
    }

    foreach (["h1", "h2", "h3", "h4", "h5"] as $tag) {
        $nodes = $dom->getElementsByTagName($tag);
        foreach ($nodes as $n) {
            $txt = trim($n->textContent);
            if ($txt !== "") {
                $candidates[] = $txt;
            }
        }
    }

    $classes = ["card-title", "course-title", "lesson-title", "title"];
    foreach ($classes as $cls) {
        $nodes = $xpath->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' {$cls} ')]");
        foreach ($nodes as $n) {
            $txt = trim($n->textContent);
            if ($txt !== "") {
                $candidates[] = $txt;
            }
        }
    }

    $best_title = null;
    foreach ($candidates as $cand) {
        if (!is_generic_title_php($cand, $GENERIC_WORDS)) {
            if ($best_title === null || strlen($cand) > strlen($best_title)) {
                $best_title = $cand;
            }
        }
    }
    if ($best_title === null && count($candidates) > 0) {
        $best_title = $candidates[0];
    }

    $iframeNodes = $xpath->query('//iframe[contains(@src,"player.vdocipher.com")]');
    $iframeSrc = null;
    if ($iframeNodes->length > 0) {
        $if = $iframeNodes->item(0);
        $iframeSrc = $if->getAttribute("src");
    }

    return [$best_title, $iframeSrc];
}

function fetch_videos($ch, $max_id, $VIDEO_URL_TMPL, $TITLE_MAP, $GENERIC_WORDS)
{
    $videos = [];
    echo "[+] enumerating /video/1 .. /video/{$max_id} ...\n";
    for ($vid = 1; $vid <= $max_id; $vid++) {
        $url = sprintf($VIDEO_URL_TMPL, $vid);
        try {
            $html = curl_get($ch, $url);
        } catch (Exception $e) {
            echo "    {$vid}: error {$e->getMessage()}\n";
            continue;
        }

        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($code != 200) {
            continue;
        }

        [$parsed_title, $vdo] = extract_video_info($html, $GENERIC_WORDS);
        if (!$vdo) {
            continue;
        }

        if (isset($TITLE_MAP[$vid])) {
            $title = $TITLE_MAP[$vid];
        } else {
            if (!$parsed_title || is_generic_title_php($parsed_title, $GENERIC_WORDS)) {
                $title = "Video {$vid}";
            } else {
                $title = $parsed_title;
            }
        }

        $title = trim(str_replace("\n", " ", $title));
        echo "{$vid}: {$title} | {$vdo}\n";
        $videos[] = [$vid, $title, $vdo];
    }
    return $videos;
}

function save_txt($videos, $OUT_TXT)
{
    $lines = [];
    foreach ($videos as $v) {
        [$vid, $title, $link] = $v;
        $lines[] = "{$vid}: {$title} | {$link}";
    }
    file_put_contents($OUT_TXT, implode("\n", $lines));
    echo "[+] saved to {$OUT_TXT}\n";
}

function save_m3u($videos, $OUT_M3U)
{
    $lines = ["#EXTM3U"];
    foreach ($videos as $v) {
        [$vid, $title, $link] = $v;
        $lines[] = "#EXTINF:-1,{$title}";
        $lines[] = $link;
    }
    file_put_contents($OUT_M3U, implode("\n", $lines));
    echo "[+] saved to {$OUT_M3U}\n";
}

function html_escape_php($s)
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function save_player_html_desktop($videos, $OUT_HTML_DESKTOP, $PUBLIC_DOMAIN_HINT)
{
    $now = date("Y-m-d H:i:s");
    usort($videos, function ($a, $b) {
        return $a[0] <=> $b[0];
    });

    $items = [];
    foreach ($videos as $v) {
        [$vid, $title, $link] = $v;
        $items[] = [
            "vid"   => $vid,
            "title" => $title,
            "url"   => $link,
        ];
    }

    $js_array = json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

    $html = <<<HTML
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8">
  <title>قائمة الدروس – متصفح</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <style>
    body {
      margin: 0;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
      background: #f3f3f3;
      direction: rtl;
    }
    .topbar {
      background: #1f2937;
      color: #fff;
      padding: 10px 15px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 15px;
    }
    .topbar input {
      padding: 5px 8px;
      border: none;
      border-radius: 4px;
      min-width: 200px;
    }
    .wrap {
      display: flex;
      height: calc(100vh - 48px);
    }
    .playlist {
      width: 330px;
      background: #fff;
      border-left: 1px solid #ddd;
      overflow-y: auto;
    }
    .item {
      padding: 10px 12px;
      border-bottom: 1px solid #eee;
      cursor: pointer;
      font-size: 14px;
    }
    .item:hover {
      background: #f8fafc;
    }
    .item.active {
      background: #e5f0ff;
      font-weight: bold;
    }
    .player {
      flex: 1;
      background: #000;
      position: relative;
    }
    .framewrap {
      position: absolute;
      inset: 0;
    }
    .framewrap iframe {
      width: 100%;
      height: 100%;
      border: 0;
    }
    .note {
      font-size: 12px;
      color: #fbbf24;
    }
    @media (max-width: 900px) {
      .wrap {
        flex-direction: column;
      }
      .playlist {
        width: 100%;
        height: 220px;
        display: block;
      }
      .player {
        height: calc(100vh - 48px - 220px);
      }
    }
  </style>
</head>
<body>
  <div class="topbar">
    <div>
      <strong>قائمة الدروس (روابط VdoCipher)</strong>
      <span class="note">آخر تحديث: {$now}</span>
    </div>
    <div>
      <input id="search" type="text" placeholder="بحث في العناوين ...">
    </div>
  </div>
  <div class="wrap">
    <div class="playlist" id="playlist"></div>
    <div class="player">
      <div class="framewrap">
        <iframe id="player" src="" allow="autoplay; encrypted-media; fullscreen; picture-in-picture" allowfullscreen referrerpolicy="origin-when-cross-origin"></iframe>
      </div>
    </div>
  </div>

  <script>
    const VIDEOS = {$js_array};
    const playlist = document.getElementById('playlist');
    const player = document.getElementById('player');
    const searchInput = document.getElementById('search');

    function renderList(filter="") {
      playlist.innerHTML = "";
      const f = filter.trim().toLowerCase();
      VIDEOS.forEach((v) => {
        if (f && !v.title.toLowerCase().includes(f)) return;
        const div = document.createElement('div');
        div.className = "item";
        div.dataset.url = v.url;
        div.dataset.vid = v.vid;
        div.textContent = v.vid + ": " + v.title;
        div.onclick = () => setActive(v.vid, v.url);
        playlist.appendChild(div);
      });
    }

    function setActive(vid, url) {
      player.src = url;
      Array.from(playlist.children).forEach(ch => {
        ch.classList.toggle("active", Number(ch.dataset.vid) == vid);
      });
    }

    renderList();
    if (VIDEOS.length > 0) {
      setActive(VIDEOS[0].vid, VIDEOS[0].url);
    }

    searchInput.addEventListener("input", (e) => {
      renderList(e.target.value);
    });
  </script>
</body>
</html>
HTML;

    file_put_contents($OUT_HTML_DESKTOP, $html);
    echo "[+] saved desktop browser player to {$OUT_HTML_DESKTOP}\n";
}

function save_player_html_mobile($videos, $OUT_HTML_MOBILE, $PUBLIC_DOMAIN_HINT)
{
    $now = date("Y-m-d H:i:s");
    usort($videos, function ($a, $b) {
        return $a[0] <=> $b[0];
    });

    $li_html = "";
    foreach ($videos as $v) {
        [$vid, $title, $link] = $v;
        $li_html .= '<li><button data-url="' . html_escape_php($link) . '" data-vid="' . $vid . '">' . $vid . ': ' . html_escape_php($title) . '</button></li>' . "\n";
    }

    $hint = html_escape_php($PUBLIC_DOMAIN_HINT);

    $html = <<<HTML
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8">
  <title>مشغل الدروس – موبايل</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <style>
    body {
      background: #0f172a;
      color: #fff;
      font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;
      margin: 0;
      padding: 10px;
    }
    h1 {
      font-size: 16px;
      margin-bottom: 10px;
    }
    ul {
      list-style: none;
      padding: 0;
      margin: 0 0 10px 0;
      max-height: 35vh;
      overflow-y: auto;
    }
    li {
      margin-bottom: 6px;
    }
    button {
      width: 100%;
      text-align: right;
      background: #1f2937;
      color: #fff;
      border: 0;
      border-radius: 6px;
      padding: 6px 10px;
      font-size: 13px;
    }
    button.active {
      background: #2563eb;
    }
    .player {
      background: #000;
      height: 50vh;
      border-radius: 8px;
      overflow: hidden;
    }
    .player iframe {
      width: 100%;
      height: 100%;
      border: 0;
    }
    .note {
      font-size: 11px;
      color: #fbbf24;
      margin-top: 6px;
    }
  </style>
</head>
<body>
  <h1>دروس موناديل (آخر تحديث: {$now})</h1>
  <ul id="list">
    {$li_html}
  </ul>
  <div class="player">
    <iframe id="player" src="" allow="autoplay; encrypted-media; fullscreen; picture-in-picture" allowfullscreen referrerpolicy="origin-when-cross-origin"></iframe>
  </div>
  <div class="note">
    إذا ظهر خطأ 2014 افتح هذا الملف من نطاقك المصرّح به في VdoCipher (مثال: {$hint}).
  </div>
  <script>
    const list = document.getElementById('list');
    const player = document.getElementById('player');
    const buttons = list.querySelectorAll('button');

    function setActive(btn) {
      const url = btn.dataset.url;
      player.src = url;
      buttons.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
    }

    if (buttons.length > 0) {
      setActive(buttons[0]);
    }

    buttons.forEach(btn => {
      btn.addEventListener('click', () => setActive(btn));
    });
  </script>
</body>
</html>
HTML;

    file_put_contents($OUT_HTML_MOBILE, $html);
    echo "[+] saved mobile browser player to {$OUT_HTML_MOBILE}\n";
}

function telegram_send_text($text, $TELEGRAM_API_URL)
{
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $TELEGRAM_API_URL,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $text,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
    ]);
    $resp = curl_exec($ch);
    if ($resp === false) {
        echo "⚠️ Telegram send error: " . curl_error($ch) . "\n";
    } else {
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($code !== 200) {
            echo "⚠️ Telegram send failed: {$resp}\n";
        }
    }
    curl_close($ch);
}

function send_videos_to_telegram($videos, $TELEGRAM_SEND_ONLY_IF_NOT_EMPTY, $TELEGRAM_API_URL, $TELEGRAM_CHAT_ID)
{
    if ($TELEGRAM_SEND_ONLY_IF_NOT_EMPTY && empty($videos)) {
        return;
    }

    usort($videos, function ($a, $b) {
        return $a[0] <=> $b[0];
    });

    $header = "📺 <b>Fresh Monadel Videos</b>\n";
    $lines = [];
    foreach ($videos as $v) {
        [$vid, $title, $link] = $v;
        $lines[] = "{$vid}: {$title}\n{$link}";
    }

    $full = $header . implode("\n", $lines);

    $MAX = 4000;
    while (strlen($full) > 0) {
        $chunk = substr($full, 0, $MAX);
        $full  = substr($full, $MAX);

        $payload = [
            "chat_id" => $TELEGRAM_CHAT_ID,
            "text"    => $chunk,
            "parse_mode" => "HTML",
            "disable_web_page_preview" => true,
        ];
        telegram_send_text($payload, $TELEGRAM_API_URL);
    }
}

try {
    $ch = curl_session_base($COOKIE_FILE);

    login_monadel($ch, $LOGIN_URL, $BASE_URL, $EMAIL, $PASSWORD, $DEVICE_ID);

    $videos = fetch_videos($ch, $MAX_VIDEO_ID, $VIDEO_URL_TMPL, $TITLE_MAP, $GENERIC_WORDS);
    echo "\n[+] total videos found: " . count($videos) . "\n";

    save_txt($videos, $OUT_TXT);
    save_m3u($videos, $OUT_M3U);
    save_player_html_desktop($videos, $OUT_HTML_DESKTOP, $PUBLIC_DOMAIN_HINT);
    save_player_html_mobile($videos, $OUT_HTML_MOBILE, $PUBLIC_DOMAIN_HINT);

    if ($GLOBALS['TELEGRAM_ENABLED']) {
        send_videos_to_telegram($videos, $GLOBALS['TELEGRAM_SEND_ONLY_IF_NOT_EMPTY'], $GLOBALS['TELEGRAM_API_URL'], $GLOBALS['TELEGRAM_CHAT_ID']);
    }

    echo "✅ Done. (HTML + Telegram)\n";
    echo "Open in browser: {$OUT_HTML_DESKTOP}\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
