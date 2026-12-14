<?php
if (!defined('minimalarchive')) {
    redirect('/');
}

if (!has_meta()) {
    redirect('/install');
}
$meta = textFileToArray(DEFAULT_METAFILE);
$imagesdir = array_key_exists('imagesfolder', $meta) ? sanitize_image_folder($meta['imagesfolder']) : null;
$title = array_key_exists('title', $meta) ? $meta['title'] : '';
$description = array_key_exists('description', $meta) ? $meta['description'] : '';
$socialimage = array_key_exists('socialimage', $meta) && $meta['socialimage'] ? 'assets/images/' . $meta['socialimage'] : '';
$favicon = array_key_exists('favicon', $meta) && $meta['favicon'] ? 'assets/images/' . $meta['favicon'] : '';
$note = array_key_exists('note', $meta) ? sanitize_html(html_entity_decode($meta['note'], ENT_QUOTES | ENT_HTML5, 'UTF-8')) : '';
$bgcolor = array_key_exists('bgcolor', $meta) && $meta['bgcolor'] ? sanitize_hex_color($meta['bgcolor'], '#c0c0c0') : '#c0c0c0';
$textcolor = array_key_exists('textcolor', $meta) && $meta['textcolor'] ? sanitize_hex_color($meta['textcolor'], '#333') : '#333';
$fontfamily = array_key_exists('fontfamily', $meta) && $meta['fontfamily'] ? sanitize_font_family($meta['fontfamily']) : default_font_family();
$sortorder = array_key_exists('sortorder', $meta) && in_array($meta['sortorder'], ['asc', 'desc', 'custom'], true) ? $meta['sortorder'] : 'asc';
$error = null;
try {
    $images = getImagesInFolder($imagesdir, $sortorder);
} catch (Exception $e) {
    $error = translate($e->getMessage(), $imagesdir);
}
?>
<!DOCTYPE html>
<html>

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title><?= $title; ?></title>
    <meta name="color-scheme" content="light only">
    <meta name="description" content="<?= $description ?>" />

    <meta property="og:title" content="<?= $title ?>">
    <meta property="og:description" content="<?= $description ?>">
    <?php if ($socialimage): ?>
        <meta property="og:image" content="<?= url($socialimage) ?>">
    <?php endif; ?>
    <meta property="og:url" content="<?= url() ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
    <?php if ($favicon): ?>
        <link rel="icon" type="image/png" href="<?= url($favicon) ?>" />
    <?php endif; ?>
    <link rel="stylesheet" href="<?= url('assets/css/index.css') ?>" type="text/css" media="screen" />
    <?php
    if ($font = getFontByName(first_font_family($fontfamily))) {
        echo "<style>" . getFontStyle($font) . "</style>";
    }
    ?>
    <?php
    echo "<style>
                body {
                    background-color: $bgcolor;
                    color: $textcolor;
                    font-family: $fontfamily;
                }
                </style>";
    ?>
</head>

<body>
    <?php
    if ($error && strlen($error)) {
        put_error($error);
    } else {
    ?>
        <header>
            <section class="title"><?= $title ?></section>
        </header>
        <main>
            <section class="Gallery" data-sort-order="<?= htmlspecialchars($sortorder, ENT_QUOTES, 'UTF-8') ?>">
                <?php
                if ($images && count($images) > 0) {
                    foreach ($images as $image) {
                        $rawImage = htmlspecialchars_decode($image, ENT_QUOTES);
                        $safeImage = htmlspecialchars($rawImage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                        $thumbnail = image_thumbnail_url($imagesdir, $rawImage, 800);
                        $srcset = image_preview_srcset($imagesdir, $rawImage);
                        $fullImage = image_full_url($imagesdir, $rawImage);
                        $output = "<div class='Image'>";
                        $output .= "<div class='Image__container'>";
                        $output .= "<img class='lazy miniarch' src='" . url('assets/css/loading.gif') . "' data-src='" . $thumbnail . "'"
                            . ($srcset ? " data-srcset='" . $srcset . "' data-sizes='(min-width: 1280px) 10vw, (min-width: 720px) 20vw, 100vw'" : '')
                            . " data-full='" . $fullImage . "' data-filename='" . $safeImage . "' title='" . $safeImage . "'/>";
                        $output .= "</div>";
                        $output .= "<div class='Image__caption'><span>" . htmlspecialchars(pathinfo($rawImage, PATHINFO_FILENAME), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "</span></div>";
                        $output .= "</div>";
                        echo $output;
                    }
                } else {
                    echo "<div class='Image'><div class='Image__container'><span class='no-images'></span></div></div>";
                }
                ?>
            </section>
            <span id="breaker"></span>
        </main>
        <footer>
            <section class="note">
                <?= $note ?>
            </section>
        </footer>
    <?php
    }
    ?>
    <script src="<?= url('assets/js/index.js') ?>"></script>
</body>

</html>