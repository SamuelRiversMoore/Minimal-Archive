<?php
if (!defined('minimalarchive') || !is_installed()) {
    redirect('/');
}
if (!has_meta()) {
    redirect('/install');
}
ensure_token();

$clientIp = $_SERVER['REMOTE_ADDR'] ?? null;
if ($clientIp) {
    $clientIp = normalize_ip($clientIp);
}

$rate_limit_error = null;
if (isset($_POST['email'])) {
    try {
        check_rate_limit($_POST['email'], $clientIp);
    } catch (\Exception $e) {
        $rate_limit_error = translate('rate_limited');
    }
}

$error = "";
$access_granted = false;
if (isset($_SESSION['id']) && validate_session($_SESSION['id'], 'id')) {
    $access_granted = true;
} else {
    if (isset($_SESSION['id'])) {
        // Stale session: clear it so the login form starts clean.
        invalidate_sessions();
        session_start();
    }
    if (isset($_POST['email'], $_POST['password'])) {
        if ($rate_limit_error) {
            $error = $rate_limit_error;
        } else {
            try {
                if (login($clientIp) === true) {
                    $access_granted = true;
                } else {
                    $error = translate('bad_credentials');
                }
            } catch (\Exception $e) {
                $error = translate('bad_credentials');
            }
        }
    }
}
unset($_POST);
?>

<?php if (false === $access_granted): ?>
    <!DOCTYPE html>
    <html>

    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <meta name="robots" content="noindex, nofollow">
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title><?= translate('editor_title') ?></title>
        <?php
        if ($font = getFontByName("Arcadia Textbook")) {
            echo "<style>" . getFontStyle($font) . "</style>";
        }
        ?>
        <link rel="stylesheet" href="<?= asset_url('assets/css/install.css') ?>">
    </head>

    <body>
        <main>
            <?php
            if (strlen($error)) {
                put_error($error);
            }
            ?>
            <section class="Form">
                <form class="pure-form pure-form-stacked" action="<?= url('/edit') ?>" method="post" accept-charset="utf-8">
                    <fieldset>
                        <legend><?= translate('editor_title') ?></legend>
                        <div class="pure-control-group">
                            <label for="email"><?= translate('email_address') ?> *</label>
                            <input id="email" type="email" placeholder="<?= translate('email_address') ?>" required="true"
                                name="email" autofocus="true" autocomplete="on">
                        </div>

                        <div class="pure-control-group">
                            <label for="password"><?= translate('password') ?> *</label>
                            <input id="password" type="password" placeholder="<?= translate('password') ?>" required="true"
                                name="password">
                        </div>

                        <input type="hidden" name="csrf_token" value="<?= get_token('edit') ?>" />
                        <button type="submit" class="pure-button pure-button-primary"><?= translate('confirm') ?></button>
                    </fieldset>
                </form>
            </section>
        </main>
        <footer>
            <section class="note">
            </section>
        </footer>
    </body>

    </html>
<?php endif; ?>

<?php
if ($access_granted):
?>
    <?php
    $meta = textFileToArray(ROOT_FOLDER . DS . 'meta.txt');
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
    $fonts = getFontsInFolder('assets/fonts');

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
        <title>Edit - <?= $title; ?></title>
        <meta name="color-scheme" content="light only">
        <meta name="robots" content="noindex, nofollow">
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <?php if ($favicon): ?>
        <link rel="icon" type="image/png" href="<?= url($favicon) ?>" />
        <?php endif; ?>
        <link rel="stylesheet" href="<?= asset_url('assets/css/edit.css') ?>" type="text/css" media="screen" />
        <?php
        if ($fonts && count($fonts)) {
            echo "<style>" . getFontsStylesheet($fonts) . "</style>";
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

            <div id="drop-area">
                <span class="drop-message"><?= translate('edit_dragzone') ?></span>
                <form>
                    <input type="hidden" name="csrf_token" value="<?= get_token('upload') ?>" />
                </form>
            </div>

            <aside class="modal">
                <label class="modal__bg" for="modal-1"></label>
                <div class="modal__inner">
                    <label class="modal__close" for="modal-1"></label>
                    <h1><?= translate('edit_mode_welcome') ?></h1>
                    <p>
                    <ul>
                        <li>
                            <div class="icon">✎</div>
                            <div><?= translate('welcome_edit_notice') ?>
                                <div>
                        </li>
                        <li>
                            <div class="icon">▣</div>
                            <div><?= translate('welcome_add_image_notice') ?>
                                <div>
                        </li>
                        <li>
                            <div class="icon">⇄</div>
                            <div><?= translate('welcome_reorder_notice') ?>
                                <div>
                        </li>
                    </ul>

                    <br />
                    </p>
                </div>
            </aside>

            <div class="edit-mode-pill"><?= translate('edit_mode') ?></div>

            <div class="editor-dock">
                <div class="editor-dock__actions">
                    <button id="cancelbtn" class="dock-action dock-action--undo" type="button">
                        <span class="dock-action__icon" aria-hidden="true">↺</span>
                        <span class="dock-action__label"><?= translate('undo') ?></span>
                    </button>
                    <button id="savebtn" class="dock-action dock-action--save" type="button">
                        <input type="hidden" name="csrf_token" value="<?= get_token('save') ?>" />
                        <span class="dock-action__icon" aria-hidden="true">✓</span>
                        <span class="dock-action__label"><?= translate('save') ?></span>
                    </button>
                    <button id="previewbtn" class="dock-action dock-action--exit" type="button">
                        <span class="dock-action__icon" aria-hidden="true">→</span>
                        <span class="dock-action__label"><?= translate('exit') ?></span>
                    </button>
                </div>

                <div class="editor-dock__scroller">
                    <div class="editor-dock__tools">
                        <div class="dock-tool dock-tool--upload">
                            <input type="hidden" name="csrf_token" value="<?= get_token('upload') ?>" />
                            <label class="dock-tool__head" for="file-input">
                                <span class="dock-tool__icon" aria-hidden="true">＋</span>
                            </label>
                            <span id="file-input-label" class="dock-tool__control dock-tool__label"><?= translate('add_images') ?></span>
                            <input id="file-input" aria-labelledby="file-input-label" type="file" name="image_upload" multiple accept='image/*' />
                        </div>

                        <div class="dock-tool dock-tool--color">
                            <label class="dock-tool__head" for="bg_color">
                                <input type="color" id="bg_color" aria-labelledby="bg_color-label" name="bg_color" value="<?= $bgcolor ?>">
                            </label>
                            <span id="bg_color-label" class="dock-tool__control dock-tool__label"><?= translate('background_color') ?></span>
                        </div>

                        <div class="dock-tool dock-tool--color">
                            <label class="dock-tool__head" for="text_color">
                                <input type="color" id="text_color" aria-labelledby="text_color-label" name="text_color" value="<?= $textcolor ?>">
                            </label>
                            <span id="text_color-label" class="dock-tool__control dock-tool__label"><?= translate('text_color') ?></span>
                        </div>

                        <div class="dock-tool dock-tool--font">
                            <label class="dock-tool__head" for="font_family">
                                <select name="font_family" id="font_family" aria-labelledby="font_family-label">
                                    <?php
                                    $i = -1;
                                    while (++$i < count($fonts)) {
                                        $selected = $fontfamily == $fonts[$i]['name'];
                                        echo "<option value='" . $fonts[$i]['name'] . "' " . ($selected ? "selected='selected'" : '') . ">" . $fonts[$i]['name'] . "</option>";
                                    } ?>
                                </select>
                            </label>
                            <span id="font_family-label" class="dock-tool__control dock-tool__label"><?= translate('font_family') ?></span>
                        </div>

                        <div class="dock-tool dock-tool--sort">
                            <label class="dock-tool__head" for="sort_order">
                                <select name="sort_order" id="sort_order" aria-labelledby="sort_order-label">
                                    <option value="asc" <?= $sortorder === 'asc' ? "selected='selected'" : '' ?>><?= translate('sort_ascending') ?></option>
                                    <option value="desc" <?= $sortorder === 'desc' ? "selected='selected'" : '' ?>><?= translate('sort_descending') ?></option>
                                    <option value="custom" <?= $sortorder === 'custom' ? "selected='selected'" : '' ?>><?= translate('sort_custom') ?></option>
                                </select>
                            </label>
                            <span id="sort_order-label" class="dock-tool__control dock-tool__label"><?= translate('sort_order') ?></span>
                        </div>
                    </div>
                </div>
            </div>
            <main>

                <header>
                    <section class="title" contenteditable='true'><?= $title ?></section>
                </header>

                <section class="Gallery" data-sort-order="<?= htmlspecialchars($sortorder, ENT_QUOTES, 'UTF-8') ?>">
                    <?php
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
                        $output .= "<div class='Image__caption'><span contenteditable='true'>" . htmlspecialchars(pathinfo($rawImage, PATHINFO_FILENAME), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "</span></div>";
                        $output .= "</div>";
                        echo $output;
                    } ?>
                </section>

                <footer>
                    <section class="note" contenteditable='true'>
                        <?= $note ?>
                    </section>
                </footer>
            </main>
        <?php
        }
        ?>
        <script src="<?= asset_url('assets/js/edit.js') ?>"></script>
    </body>

    </html>
<?php endif; ?>
